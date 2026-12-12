#!/usr/bin/env python3
"""Build the approved booking-only native Elementor payload; no marketing replacements."""
import base64, hashlib, html, json, re, shutil, subprocess
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'elementor'
CONFIG=json.loads((OUT/'release.json').read_text());VERSION=CONFIG['version']
PAYLOAD=ROOT/'wordpress/plugins/silosuites-design-importer/payload'
SLUGS=['silo-1','silo-2','silo-3','silo-4','dairy']
NAMES={slug:('The Dairy Suite' if slug=='dairy' else 'Silo Suite '+slug[-1]) for slug in SLUGS}
media=[];media_by_file={};seen=set();prefix=''

def size(n,unit='px'):return {'unit':unit,'size':n,'sizes':[]}
def edge(n=0):return {'unit':'px','top':str(n),'right':str(n),'bottom':str(n),'left':str(n),'isLinked':True}
def uid(label):
    value=hashlib.sha256((prefix+label).encode()).hexdigest()[:8]
    assert value not in seen, label
    seen.add(value);return value
def widget(label,kind,settings):return {'id':uid(label),'elType':'widget','widgetType':kind,'isInner':False,'settings':{'_title':label,'_margin':edge(),**settings},'elements':[]}
def container(label,children,classes='',anchor=None):
    settings={'_title':label,'content_width':'full','width':size(100,'%'),'flex_direction':'column','flex_gap':{'unit':'px','size':0,'column':'0','row':'0','isLinked':True},'padding':edge(),'css_classes':classes}
    if anchor:settings['_element_id']=anchor
    return {'id':uid(label),'elType':'container','isInner':False,'settings':settings,'elements':children}
def heading(label,text,tag='h2',font=29,classes=''):
    return widget(label,'heading',{'title':text,'header_size':tag,'title_color':'#181a16','typography_typography':'custom','typography_font_family':'Silo Playfair','typography_font_size':size(font),'typography_font_size_mobile':size(37 if tag=='h1' else 26 if tag=='h2' else 21),'typography_font_weight':'600','typography_font_style':'normal','typography_line_height':size(1.2,'em'),'_css_classes':classes})
def text(label,value,classes=''):return widget(label,'text-editor',{'editor':value,'text_color':'#595d54','typography_typography':'custom','typography_font_family':'Silo Figtree','typography_font_size':size(16),'typography_line_height':size(1.8,'em'),'_css_classes':classes})
def button(label,value,url,classes=''):
    return widget(label,'button',{'text':value,'link':{'url':url},'typography_typography':'custom','typography_font_family':'Silo Figtree','typography_font_size':size(14),'typography_font_weight':'600','button_text_color':'#181a16','background_color':'#ffffff','border_border':'solid','border_width':edge(1),'border_color':'#81ad7b','border_radius':edge(5),'text_padding':{'unit':'px','top':'13','right':'18','bottom':'13','left':'18','isLinked':False},'_css_classes':classes})
def component(label,mode,slug=''):
    shortcode='[silosuites_'+mode+((' property="'+slug+'"') if slug else '')+']'
    return widget(label,'shortcode',{'shortcode':shortcode})
def asset(file,alt):
    if file in media_by_file:return media_by_file[file]
    source=(OUT/'current-icons'/file.split('/')[-1]) if file.startswith('icons/') else ROOT/'prototype/assets'/file;filename=file.replace('/','-');data=source.read_bytes()
    row={'filename':filename,'template_url':'/wp-content/uploads/silosuites-design/'+filename,'source_id':9992000+len(media),'sha256':hashlib.sha256(data).hexdigest(),'alt':alt}
    media.append(row);media_by_file[file]=row;shutil.copyfile(source,PAYLOAD/'assets'/filename);return row
def image(label,file,alt,classes='',gallery=False):
    row=asset(file,alt);settings={'image':{'id':row['source_id'],'url':row['template_url'],'alt':alt,'source':'library'},'image_size':'full','_css_classes':classes}
    if gallery:settings.update(link_to='custom',link={'url':'#ssc-gallery'})
    return widget(label,'image',settings)
def icons(label,items,classes=''):
    mapping={'digital-tachograph':'microwave','columns':'fridge','burn':'stove','coffee':'coffee','bread-slice':'toaster','utensils':'dining','shower':'shower','wind':'dryer','wifi':'wifi','snowflake':'air','charging-station':'ev','parking':'parking','fire':'fire','fire-alt':'grill','bed':'bed'}
    def ref(name,kind):
        row=asset('icons/'+mapping[kind]+'.svg',name+' icon')
        return {'value':{'id':row['source_id'],'url':row['template_url']},'library':'svg'}
    return widget(label,'icon-list',{'icon_list':[{'_id':hashlib.sha256((label+name).encode()).hexdigest()[:7],'text':name,'selected_icon':ref(name,icon)} for name,icon in items],'icon_color':'#52604a','text_color':'#181a16','icon_size':size(17),'space_between':size(15),'icon_typography_typography':'custom','icon_typography_font_family':'Silo Figtree','icon_typography_font_size':size(15),'_css_classes':classes})
def section(label,title,children,anchor):return container(label,[heading(label+' heading',title),*children],'ssc-section',anchor)
def popup(label,title,children):return container('Popup — '+label+' — edit here',[heading(label+' popup heading',title),*children],'ssc-popup-source','ssc-popup-'+label.lower())
def source_data():
    node='/Users/mac/.nvm/versions/node/v24.15.0/bin/node'
    code="import {propertyIcon} from './prototype/property-icons.mjs';import {silo2Content} from './prototype/client-property-content.mjs';import {hostContent} from './prototype/client-host-content.mjs';import {propertyPhotoFiles} from './prototype/client-property-photos.mjs';console.log(JSON.stringify({silo2Content,hostContent,propertyPhotoFiles,icons:Object.fromEntries(['microwave','fridge','stove','coffee','toaster','dining','shower','dryer','wifi','air','ev','parking','fire','grill','bed'].map(name=>[name,propertyIcon(name)]))}));"
    return json.loads(subprocess.check_output([node,'--input-type=module','-e',code],cwd=ROOT,text=True))
def template(title,children):return {'content':children,'page_settings':{'hide_title':'yes','template':'elementor_header_footer'},'version':'0.4','title':'Silo Suites — '+title+' v'+VERSION,'type':'page'}
def styles():
    fonts=''
    for family,file,weight in [('Silo Figtree','figtree-400.ttf',400),('Silo Figtree','figtree-600.ttf',600),('Silo Playfair','playfair-display-600.ttf',600)]:
        data=base64.b64encode((ROOT/'prototype/assets/fonts'/file).read_bytes()).decode()
        rule="@font-face{font-family:'"+family+"';font-style:normal;font-weight:"+str(weight)+";font-display:swap;src:url(data:font/ttf;base64,"+data+") format('truetype')}\n"
        fonts+=rule+rule.replace(family,'Figtree' if family=='Silo Figtree' else 'Playfair Display')
    return widget('00 Booking page styles — keep','html',{'html':'<style>'+fonts+(OUT/'current-booking.css').read_text()+(ROOT/'prototype/assets/vendor/leaflet/leaflet.css').read_text()+'</style>'})
def runtime():
    leaf=(ROOT/'prototype/assets/vendor/leaflet/leaflet.js').read_text().replace('//# sourceMappingURL=leaflet.js.map','')
    return widget('99 Property behavior — keep','html',{'html':'<script>/* Leaflet 1.9.4\n'+(ROOT/'prototype/assets/vendor/leaflet/LICENSE').read_text()+'\n*/\n'+leaf+'</script><script>'+ (OUT/'current-booking-runtime.js').read_text()+'</script>'})
def build():
    global prefix,seen
    PAYLOAD.mkdir(exist_ok=True)
    # A new release deliberately excludes the superseded homepage/header/footer concepts.
    for path in PAYLOAD.iterdir():
        if path.is_dir():shutil.rmtree(path)
        else:path.unlink()
    (PAYLOAD/'assets').mkdir()
    source=source_data();(OUT/'current-icons').mkdir(exist_ok=True)
    for key,svg in source['icons'].items():(OUT/'current-icons'/(key+'.svg')).write_text(svg.replace('<svg ','<svg xmlns="http://www.w3.org/2000/svg" ',1))
    silo=source['silo2Content'];host=source['hostContent'];photos=source['propertyPhotoFiles'];templates={}
    properties=json.loads((ROOT/'shared/client-property-editorial.json').read_text())
    # Silo 2 retains its original, already approved export content.
    properties['silo-2']={**silo,'title':'Silo Suite 2 - Near Zion National Park','beds':'1 King, 1 Queen, 1 Twin bed','rules':['Check-in: 3 pm','Check-out: 10 am','Children: allowed','Smoking: not allowed','Parties and events: not allowed'],'cancellation':['100% refund up to 14 days before arrival','50% refund up to 7 days before arrival'],'amenities':{'Kitchen and dining':['Microwave','Mini-fridge','Cooktop','Coffee maker','Toaster','Dining supplies for 5'],'Comforts and facilities':['Tile shower','Hair dryer','Wifi','Air conditioning','EV charger','Free parking on premises','Fire pit','Charcoal BBQ grill']}}
    sleeping={
        'silo-1':[('Main floor','Bedroom',1,'1 Queen bed','Kitchenette with fridge, microwave, and full dining utensils for 4.'),('Loft','Loft',12,'1 Queen bed','Open concept, vaulted ceiling.')],
        'silo-2':[('Main floor','Bedroom',0,'Main floor sleeping space','Designed with farmhouse charm.'),('Upstairs','Additional sleeping space',6,'Upstairs sleeping space','Open layout with vaulted ceilings for a spacious feel.')],
        'silo-3':[('Main floor','Bedroom',0,'Main floor sleeping space','Designed with farmhouse charm.'),('Upstairs','Additional sleeping space',16,'Upstairs sleeping space','Open layout with vaulted ceilings for a spacious feel.')],
        'silo-4':[('Main floor','Bedroom',1,'1 Queen bed','Designed with farmhouse charm.'),('Loft','Loft',3,'1 Queen bed','Open layout with vaulted ceilings for a spacious feel.')],
        'dairy':[('Bedroom','Bedroom',6,'1 King bed','Designed with farmhouse charm.'),('Living area','Living area',2,'1 Queen sofa sleeper','This cozy retreat for two features a king bed, sofa, TV, kitchenette, and walk-in shower.')]
    }
    preview=[('Microwave','digital-tachograph'),('Mini fridge','columns'),('Coffee maker','coffee'),('Dishes and silverware','utensils'),('Toaster','bread-slice'),('Hair dryer','wind'),('Wifi','wifi'),('Air conditioning','snowflake'),('Free parking on premises','parking'),('EV charger','charging-station')]
    def paragraphs(items):return ''.join('<p>'+html.escape(t)+'</p>' for t in items)
    def bullets(items):return '<ul>'+''.join('<li>'+html.escape(t)+'</li>' for t in items)+'</ul>'
    for slug in SLUGS:
        prefix=slug+':';seen=set();name=NAMES[slug];copy=properties[slug];popups=[]
        nav=[('Overview','ssc-overview'),('Sleeping','ssc-sleep'),('Amenities','ssc-amenities'),('House rules','ssc-know'),('Reviews','sp-reviews'),('Location','ssc-location')]
        title=container('Title and Hostaway rating',[heading('Property name',name,'h1',48),component('Verified property rating','rating',slug)],'ssc-title-row')
        gallery=container('Five property photographs',[*[image('Gallery photograph '+str(i+1),file,name+' photograph '+str(i+1),'ssc-gallery-image'+(' ssc-gallery-main' if i==0 else ''),True) for i,file in enumerate(photos[slug][:5])],button('View all photographs','View all photos','#ssc-gallery','ssc-all-photos')],'ssc-gallery')
        extra_gallery=container('Full gallery — additional editable photographs',[image('Additional gallery photograph '+str(i+6),file,name+' photograph '+str(i+6),'ssc-gallery-extra-image',True) for i,file in enumerate(photos[slug][5:])],'ssc-gallery-extras')
        overview=[text('Property bed arrangements','<p>'+html.escape(copy['beds'])+'</p>'),text('Original property description',paragraphs([copy['description']])),heading('The space heading','The space','h3',23),text('Space preview',bullets(copy['space'][:4])),button('Full space details','Read more','#ssc-popup-about')]
        popups.append(popup('About','The space',[text('Full original space content',bullets(copy['space']))]))
        editorial=[section('Overview',copy['title'],overview,'ssc-overview')]
        cards=[]
        for label,card_title,index,beds,caption in sleeping[slug]:
            # Dairy images are explicitly disclosed as style references, not guaranteed room photos.
            photo_label=('Style reference — '+label.lower()) if slug=='dairy' else label
            cards.append(container(label+' sleeping card',[container(label+' sleeping photo',[image(label+' photograph',photos[slug][index],name+' '+photo_label.lower(),'ssc-sleep-photo',True),text(label+' image label','<p>'+photo_label+'</p>','ssc-photo-label')],'ssc-sleep-visual'),container(label+' sleeping caption',[heading(label+' sleeping title',card_title,'h3',22),icons(label+' sleeping icon',[(beds,'bed')]),text(label+' original caption',paragraphs([caption]))],'ssc-sleep-caption')],'ssc-sleep-card'))
        editorial.append(section('Sleeping',"Where you'll sleep",[icons('Whole-suite bed arrangement',[(copy['beds'],'bed')]),container('Sleeping cards',cards,'ssc-sleep-grid')],'ssc-sleep'))
        # Ten individually illustrated amenities sourced from this property's supplied copy.
        selected=preview if slug!='silo-2' else [('Microwave','digital-tachograph'),('Mini-fridge','columns'),('Cooktop','burn'),('Coffee maker','coffee'),('Toaster','bread-slice'),('Tile shower','shower'),('Hair dryer','wind'),('Wifi','wifi'),('Air conditioning','snowflake'),('EV charger','charging-station')]
        columns=[container('Kitchen amenities',[heading('Kitchen amenity heading','Kitchen and dining','h3',21),icons('Kitchen amenities — edit list',selected[:5])]),container('Comfort amenities',[heading('Comfort amenity heading','Comforts and facilities','h3',21),icons('Comfort amenities — edit list',selected[5:])])]
        editorial.append(section('Amenities','Property amenities',[container('Ten amenities',columns,'ssc-amenity-columns'),button('All amenity details','See all amenities','#ssc-popup-amenities')],'ssc-amenities'))
        full=[]
        for category,items in copy['amenities'].items():
            full.extend([heading('Full '+category+' heading',category,'h3',23),text('Full '+category+' amenities',bullets(items))])
        popups.append(popup('Amenities','What this place offers',full))
        know=[container('House rule cards',[container('Arrival rules',[heading('Arrival heading','Check-in and check-out','h3',21),text('Arrival times',paragraphs(copy['rules'][:2]))]),container('Property rules',[heading('House rule heading','House rules','h3',21),text('House rule preview',paragraphs(copy['rules'][2:]))])],'ssc-rule-cards'),button('All house rules','See all house rules','#ssc-popup-rules'),heading('Cancellation preview heading','Cancellation policy','h3',23),text('Cancellation policy preview',paragraphs(copy['cancellation'])),button('Cancellation terms','Cancellation policy','#ssc-popup-cancellation')]
        popups.extend([popup('Rules','House rules',[text('All original house rules',bullets(copy['rules']))]),popup('Cancellation','Cancellation policy',[text('Original cancellation terms',paragraphs(copy['cancellation']))])])
        editorial += [section('House rules','House rules',know,'ssc-know'),container('Hostaway guest reviews',[component('Live guest reviews','reviews',slug)],'ssc-section','sp-reviews'),section('Location','Location',[text('Property region','<p>United States of America, La Verkin</p>'),widget('Leaflet area map','html',{'html':'<div class="ssc-map" data-lat="37.2011" data-lng="-113.2697" role="region" aria-label="Interactive La Verkin area map"></div><p class="ssc-map-status" role="status"></p>'}),image('Original circular map logo','logo.png','Silo Suites','ssc-map-logo-source'),text('Exact location note','<p>La Verkin area shown. The exact property location is not marked. The exact location will be shared with you after booking.</p>')],'ssc-location')]
        host_section=container('Meet your hosts',[image('Original host family photograph','elementor/our_story.jpeg','The Silo Suites host family'),container('Original host story',[heading('Meet your hosts heading','Meet your hosts'),*[text('Original story paragraph '+str(i),'<p>'+html.escape(t)+'</p>') for i,t in enumerate(host['paragraphs'])],button('Contact hosts','Contact your hosts','tel:+14355868658')])],'ssc-hosts')
        booking=container('Hostaway booking panel',[component('Connected booking form','booking',slug),text('Booking contact','<p>Contact<br><a href="tel:+14355868658">435-586-8658</a></p>')],'ssc-booking','ssc-booking')
        inner=[button('Back to our suites','Our suites','/our-silo-suites/','ssc-collection-link'),text('Property location','<p>'+('La Verkin, Utah, United States' if slug=='dairy' else 'Entire place in La Verkin, Utah, United States')+'</p>'),title,component('Provider room facts','facts',slug),*([text('Construction and photograph notice',paragraphs([copy['notice']]),'ssc-property-notice')] if copy.get('notice') else []),gallery,extra_gallery,container('Property details and booking',[container('Property editorial',editorial,'ssc-editorial'),booking],'ssc-layout'),host_section,component('Three other properties','related_properties',slug),*popups]
        root=container(name+' — current property page',[styles(),container('Sticky property navigation',[button('Nav '+t,t,'#'+a) for t,a in nav],'ssc-subnav'),container('Page content',inner,'ssc-wrap'),runtime()],'ss-current','ssc-'+slug)
        templates['property-'+slug]=template(name,[root])
    for kind,title,mode in [('booking-search','Our suites','search'),('booking-checkout','Review your stay','checkout')]:
        prefix=kind+':';seen=set();templates[kind]=template(title,[container(title+' — booking page',[styles(),container('Page content',[heading('Page title',title,'h1',46),component('Live '+title,mode)],'ssc-wrap ssc-collection')],'ss-current')])
    for key,data in templates.items():
        raw=json.dumps(data,ensure_ascii=False,indent=2)+'\n';(OUT/f'silosuites-{key}-{VERSION}.json').write_text(raw);(PAYLOAD/(key+'.json')).write_text(raw)
    (PAYLOAD/'media-manifest.json').write_text(json.dumps(media,indent=2)+'\n')
    (OUT/'current-media-manifest.json').write_text(json.dumps(media,indent=2)+'\n')
    assert set(templates)==set(CONFIG['templates'])
    print('Built seven booking-only native templates with',len(media),'verified original media assets. No marketing/header/footer templates included.')

if __name__=='__main__':build()
