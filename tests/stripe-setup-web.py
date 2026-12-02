"""Loopback setup tests with synthetic keys and an in-memory saver; no Stripe requests."""
import json,sys,threading,unittest
from pathlib import Path
from urllib.request import Request,urlopen
from urllib.error import HTTPError
from urllib.parse import urlencode
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'tools'))
from stripe_test_setup_web import make_server,validate_keys

class SetupTests(unittest.TestCase):
    def setUp(self):
        self.saved=[];self.calls=[]
        def verify(secret):self.calls.append(secret);return 'acct_synthetic'
        self.server=make_server(verify,lambda name,value:self.saved.append((name,value)))
        self.thread=threading.Thread(target=self.server.serve_forever,daemon=True);self.thread.start();self.url=self.server.origin
    def tearDown(self):self.server.shutdown();self.server.server_close();self.thread.join()
    def post(self,origin=None,token=None,public='pk_test_synthetic',secret='sk_test_synthetic',extra_headers=None):
        headers={'Origin':origin or self.url,'Content-Type':'application/x-www-form-urlencoded'};headers.update(extra_headers or {})
        req=Request(self.url+'/save',data=urlencode({'token':self.server.token if token is None else token,'publishable_key':public,'secret_key':secret}).encode(),headers=headers)
        try:
            with urlopen(req) as response:return response.status,json.load(response)
        except HTTPError as error:return error.code,json.load(error)
    def test_form_has_paste_and_reveal(self):
        with urlopen(self.url) as response:
            html=response.read().decode();self.assertIn('Show keys on this screen',html);self.assertIn('⌘V',html);self.assertNotIn('https://',html)
    def test_saves_test_keys_only_after_verification(self):
        code,data=self.post();self.assertEqual(code,200);self.assertTrue(self.server.saved);self.assertEqual(self.calls,['sk_test_synthetic']);self.assertEqual(self.saved[0][1]['mode'],'test');self.assertNotIn('sk_test_synthetic',json.dumps(data))
    def test_other_origin_denied(self):self.assertEqual(self.post(origin='https://unrelated.example')[0],403);self.assertFalse(self.saved or self.calls)
    def test_wrong_token_denied(self):self.assertEqual(self.post(token='invalid')[0],403);self.assertFalse(self.saved or self.calls)
    def test_live_keys_denied(self):self.assertEqual(self.post(public='pk_live_synthetic',secret='sk_live_synthetic')[0],400);self.assertFalse(self.saved or self.calls)
    def test_validation_failure_preserves_configuration(self):
        def reject(secret):raise ValueError('Provider accidentally echoed '+secret)
        self.server.verifier=reject
        code,data=self.post();self.assertEqual(code,400);self.assertFalse(self.saved);self.assertFalse(self.server.saved);self.assertNotIn('sk_test_synthetic',json.dumps(data))
    def test_foreign_host_denied(self):self.assertEqual(self.post(extra_headers={'Host':'unrelated.example'})[0],403);self.assertFalse(self.saved or self.calls)
    def test_oversized_request_denied(self):self.assertEqual(self.post(public='pk_test_'+'a'*17000)[0],400);self.assertFalse(self.saved or self.calls)
    def test_success_cannot_be_replayed(self):
        self.assertEqual(self.post()[0],200);self.assertEqual(self.post()[0],409);self.assertEqual(len(self.saved),1);self.assertEqual(len(self.calls),1)
    def test_disk_failure_never_echoes_credentials(self):
        def reject(name,value):raise OSError('Cannot save '+value['secret_key'])
        self.server.saver=reject
        code,data=self.post();self.assertEqual(code,500);self.assertFalse(self.server.saved);self.assertNotIn('sk_test_synthetic',json.dumps(data))

if __name__=='__main__':unittest.main()
