#!/usr/bin/env python3
"""Read-only fee-label proof: fee catalogue and price calculation, never reservation/payment operations."""
import argparse
import time
from urllib.error import HTTPError
from hostaway_discover import read_private,save_private,request_json
from hostaway_payment_preflight import read_config
from hostaway_booking_probe import call


def main():
    parser=argparse.ArgumentParser(description=__doc__);parser.add_argument("--listing-id",choices=["143824","143823","143826","143825","603415"],default="143824");listing=parser.parse_args().listing_id
    credentials=read_private('hostaway.json');cached=read_private('hostaway-token.json');account=str(credentials['account_id']);token=cached.get('access_token')
    if not token or cached.get('account_id')!=account or cached.get('expires_at',0)<time.time()+60:
        auth=request_json('/accessTokens',auth={'grant_type':'client_credentials','client_id':account,'client_secret':credentials['client_secret'],'scope':'general'})
        token=auth['access_token'];save_private('hostaway-token.json',{'account_id':account,'access_token':token,'expires_at':time.time()+float(auth.get('expires_in',3600))})
    fees=read_config('/listingFeeSettings/'+listing,token)['result']
    selected=[{'listingFeeSettingId':int(f['id']),'name':f['feeType'],'quantity':10 if f.get('feeTitle')=='Hot Springs Day pass' and f.get('isQuantitySelectable') else 1} for f in fees if not f.get('isMandatory')]
    if len(selected)>30:raise ValueError('Unexpected catalogue size')
    quote=call('/listings/'+listing+'/calendar/priceDetails',token,{'version':2,'startingDate':'2027-01-14','endingDate':'2027-01-16','numberOfGuests':2,'components':selected})
    fields=['id','feeType','feeTitle','feeAppliedPer','amount','amountType','isMandatory','isQuantitySelectable']
    safe_fees=[{k:f.get(k) for k in fields} for f in fees]
    fields=['type','name','title','alias','value','total','isIncludedInTotalPrice','isOverriddenByUser','isMandatory','isDeleted','isQuantitySelectable','listingFeeSettingId','quantity']
    safe_quote={'totalPrice':quote['totalPrice'],'components':[{k:c.get(k) for k in fields} for c in quote['components']]}
    save_private('checkout-fee-label-proof.json',{'listing_id':listing,'fees':safe_fees,'quote':safe_quote,'selected':selected})
    catalogue={str(f['id']):f for f in safe_fees}
    labels=[]
    for c in safe_quote['components']:
        if c.get('isIncludedInTotalPrice') and not c.get('isDeleted') and c.get('name')=='otherFees':
            fee=catalogue.get(str(c.get('listingFeeSettingId')))
            if not fee or not fee.get('feeTitle'):raise ValueError('Included custom fee has no verified title')
            labels.append(fee['feeTitle'])
    print('Verified custom-fee labels:',labels)
    print('Read-only catalogue/price calculation complete. No reservation, payment, guest, messaging or inventory operation performed.')

if __name__=='__main__':
    try:main()
    except HTTPError as error:raise SystemExit('Read-only proof returned HTTP '+str(error.code)+'. Provider body suppressed.')
    except Exception as error:raise SystemExit('Read-only proof stopped ('+type(error).__name__+'). Credentials/provider body suppressed.')
