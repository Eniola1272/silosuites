#!/usr/bin/env python3
"""One-use loopback form for privately pasting Stripe TEST keys. No payment writes."""
import hmac
import json
import secrets
import time
import webbrowser
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, HTTPServer
from urllib.parse import parse_qs
from urllib.request import Request, build_opener
from hostaway_discover import NoRedirect, PRIVATE, save_private

def validate_keys(public, secret):
    import re
    if not re.fullmatch(r'pk_test_[A-Za-z0-9]+',public) or not re.fullmatch(r'(?:sk|rk)_test_[A-Za-z0-9]+',secret):
        raise ValueError('Use a test publishable key beginning pk_test_ and a test secret key beginning sk_test_ (or rk_test_). Live keys are not accepted.')

def verify_secret(secret):
    request=Request('https://api.stripe.com/v1/account',headers={'Authorization':'Bearer '+secret,'Accept':'application/json'},method='GET')
    try:
        with build_opener(NoRedirect()).open(request,timeout=20) as response:raw=response.read(262145)
        if len(raw)>262144:raise ValueError('Response too large')
        data=json.loads(raw)
        if data.get('object')!='account' or not isinstance(data.get('id'),str) or not data['id'].startswith('acct_'):raise ValueError('Unexpected account response')
        return data['id']
    except Exception:
        raise ValueError('Stripe could not verify the test secret key. Check that it is copied completely and has account-read permission, then retry. Nothing was saved.') from None

PAGE='''<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title>Silo Suites private Stripe setup</title><style>body{font:16px/1.6 system-ui,sans-serif;background:#f7f8f6;color:#181a16;margin:0;padding:32px 20px}main{max-width:640px;margin:30px auto;background:#fff;border:1px solid #d8d8cc;border-radius:12px;padding:28px}h1{font-size:25px;line-height:1.25}label{display:block;font-weight:600;margin-top:22px}input[type=password],input[type=text]{box-sizing:border-box;width:100%;margin-top:8px;border:1px solid #aeb6a8;border-radius:6px;padding:13px;font:14px ui-monospace,monospace}button{background:#526f4d;color:white;border:0;border-radius:6px;padding:14px 20px;font:600 16px system-ui;cursor:pointer;margin-top:24px}button:disabled{opacity:.6}small{display:block;color:#595d54}.toggle{font-weight:400;margin-top:14px}#status{white-space:pre-wrap}:focus-visible{outline:3px solid #81ad7b;outline-offset:3px}</style><main><h1>Silo Suites private Stripe setup</h1><p>Paste with <strong>⌘V</strong>. You can reveal the keys to check them before saving.</p><p>This page runs on your computer. It verifies the test secret key with Stripe and saves the keys privately. It creates no payment or Hostaway reservation.</p><form autocomplete="off"><input type="hidden" name="token" value="__TOKEN__"><label for="publishable">Test publishable key</label><input id="publishable" name="publishable_key" type="password" required spellcheck="false" autocapitalize="off" autocomplete="off" placeholder="pk_test_…"><label for="secret">Test secret key</label><input id="secret" name="secret_key" type="password" required spellcheck="false" autocapitalize="off" autocomplete="off" placeholder="sk_test_…"><label class="toggle"><input type="checkbox" id="reveal"> Show keys on this screen</label><small>Use keys from the same Stripe account connected to Hostaway. Never paste them into chat.</small><button type="submit">Verify and save privately</button></form><p id="status" role="status" aria-live="polite"></p></main><script>const form=document.querySelector('form'),status=document.querySelector('#status'),button=form.querySelector('button');document.querySelector('#reveal').addEventListener('change',event=>{for(const id of ['publishable','secret'])document.getElementById(id).type=event.target.checked?'text':'password'});form.addEventListener('submit',async event=>{event.preventDefault();button.disabled=true;status.textContent='Checking the test connection…';try{const result=await fetch('/save',{method:'POST',credentials:'omit',body:new URLSearchParams(new FormData(form)),headers:{'Content-Type':'application/x-www-form-urlencoded'}});const data=await result.json();status.textContent=data.message;if(!result.ok){button.disabled=false;return}for(const input of form.querySelectorAll('input')){input.value='';input.disabled=true}button.textContent='Saved privately';}catch(_){status.textContent='Could not complete setup. Keep this page open and retry, or restart the setup command.';button.disabled=false}});</script></html>'''

def make_server(verifier=verify_secret,saver=save_private):
    class Handler(BaseHTTPRequestHandler):
        def log_message(self,*args):pass
        def send(self,status,content,kind='application/json'):
            encoded=content.encode();self.send_response(status)
            for k,v in {'Content-Type':kind+'; charset=utf-8','Content-Length':str(len(encoded)),'Cache-Control':'no-store','Referrer-Policy':'no-referrer','X-Content-Type-Options':'nosniff','Content-Security-Policy':"default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"}.items():self.send_header(k,v)
            self.end_headers();self.wfile.write(encoded)
        def allowed_host(self):return self.headers.get('Host')==self.server.address
        def do_GET(self):
            if not self.allowed_host():return self.send(403,'{}')
            if self.path=='/favicon.ico':return self.send(200,'','image/x-icon')
            if self.path!='/':return self.send(404,'{}')
            self.send(200,PAGE.replace('__TOKEN__',self.server.token),'text/html')
        def do_POST(self):
            if not self.allowed_host() or self.headers.get('Origin')!=self.server.origin:return self.send(403,json.dumps({'message':'This setup accepts requests only from its own local page.'}))
            if self.path!='/save' or self.server.saved:return self.send(409,json.dumps({'message':'This one-use setup has already finished. Restart it to change the keys.'}))
            try:
                length=int(self.headers.get('Content-Length','0'))
                if length<1 or length>16384 or self.headers.get_content_type()!='application/x-www-form-urlencoded':raise ValueError('Invalid setup request.')
                values=parse_qs(self.rfile.read(length).decode('utf-8'),keep_blank_values=True,strict_parsing=True)
                if set(values)!={'token','publishable_key','secret_key'} or any(len(v)!=1 for v in values.values()) or not hmac.compare_digest(values['token'][0].encode('utf-8'),self.server.token.encode('utf-8')):return self.send(403,json.dumps({'message':'Reload this private setup page and try again.'}))
                public=values['publishable_key'][0].strip();secret=values['secret_key'][0].strip();validate_keys(public,secret)
            except (ValueError,UnicodeError):return self.send(400,json.dumps({'message':'Invalid request. Paste complete test-mode keys beginning pk_test_ and sk_test_ (or rk_test_). Nothing was saved.'}))
            try:
                account=self.server.verifier(secret)
            except Exception:return self.send(400,json.dumps({'message':'Stripe could not verify the test secret key. Check the complete key and account-read permission, then retry. Nothing was saved.'}))
            try:
                self.server.saver('stripe-test.json',{'publishable_key':public,'secret_key':secret,'mode':'test','account_id':account,'connection_checked_at_utc':datetime.now(timezone.utc).isoformat(),'scope':'Stripe test development only; no live payments or Hostaway reservation writes authorized by this setup'})
            except Exception:return self.send(500,json.dumps({'message':'Setup could not save the private configuration. No credentials are displayed. Check private folder permissions and retry.'}))
            self.server.saved=True;self.send(200,json.dumps({'message':'Saved privately. The Stripe test secret key connection was verified. The publishable-key pairing will be checked when the Stripe form is mounted. No payment or Hostaway reservation was created. You can close this page.'}))
    server=HTTPServer(('127.0.0.1',0),Handler);server.timeout=.5;server.saved=False;server.token=secrets.token_urlsafe(32)
    server.verifier=verifier;server.saver=saver
    server.address='127.0.0.1:'+str(server.server_port);server.origin='http://'+server.address
    return server

def main(open_browser=True):
    PRIVATE.mkdir(mode=0o700,exist_ok=True)
    if PRIVATE.is_symlink() or PRIVATE.stat().st_mode&0o077:raise ValueError('The private folder must be protected (0700) and not a symlink.')
    server=make_server();print('Open private setup: '+server.origin+'/',flush=True)
    if open_browser:webbrowser.open(server.origin+'/')
    deadline=time.monotonic()+900
    try:
        while not server.saved and time.monotonic()<deadline:server.handle_request()
    finally:server.server_close()
    print('Saved privately. Stripe test connection verified. No payments or Hostaway changes.' if server.saved else 'Setup timed out without saving. Restart the command to try again.',flush=True)
