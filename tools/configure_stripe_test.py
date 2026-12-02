#!/usr/bin/env python3
"""Save Stripe TEST keys privately. Optional browser mode verifies account access with a read-only request."""
from getpass import getpass
from hostaway_discover import save_private,PRIVATE
import re

def main():
    PRIVATE.mkdir(mode=0o700,exist_ok=True)
    if PRIVATE.is_symlink() or PRIVATE.stat().st_mode & 0o077:raise ValueError('Private folder must be protected (0700) and not a symlink')
    print('Use test-mode keys from the SAME Stripe account connected to Hostaway. No live keys.')
    public=getpass('Stripe test publishable key (hidden): ').strip()
    secret=getpass('Stripe test secret key (hidden): ').strip()
    if not re.fullmatch(r'pk_test_[A-Za-z0-9]+',public) or not re.fullmatch(r'(?:sk|rk)_test_[A-Za-z0-9]+',secret):raise ValueError('Only Stripe test-mode keys are accepted. Nothing saved.')
    save_private('stripe-test.json',{'publishable_key':public,'secret_key':secret,'mode':'test','scope':'Custom WordPress checkout development; no live payments authorised'})
    print('Saved privately. No Stripe or Hostaway request was made.')
if __name__=='__main__':
    import argparse
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--browser',action='store_true',help='Use a private local form with paste and show/hide controls instead of hidden terminal prompts.')
    parser.add_argument('--no-open',action='store_true',help='Print the local setup URL without opening the default browser.')
    args=parser.parse_args()
    try:
        if args.browser:
            from stripe_test_setup_web import main as browser_main
            browser_main(open_browser=not args.no_open)
        else:main()
    except (ValueError,EOFError,KeyboardInterrupt) as error:raise SystemExit(str(error) or 'Cancelled. Nothing saved.')
