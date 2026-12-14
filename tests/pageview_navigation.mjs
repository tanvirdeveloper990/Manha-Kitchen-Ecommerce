import assert from 'node:assert/strict';
globalThis.document={};
globalThis.window={location:{pathname:'/',origin:'https://store.example'},history:{pushState(_state,_title,url){window.location.pathname=url;},replaceState(_state,_title,url){window.location.pathname=url;}},sessionStorage:{getItem:()=>JSON.stringify([{id:7,name:'Saree',price:100,qty:1}])},localStorage:{getItem:()=>null,setItem:()=>{}}};
const {trackPage}=await import('../resources/js/Storefront/tracking.js');const settings={gtm_container_id:'GTM-TEST123'};
const page=(name,url,props={})=>({component:'Storefront/'+name,url,props:{storeSettings:settings,...props}});
const events=name=>window.dataLayer.filter(entry=>entry.event===name);
const pageViews=()=>events('page_view').length;
trackPage(page('Home','/',{products:[]}));assert.equal(pageViews(),1);console.log('PASS: Initial page emits one PageView');
for(const [name,url,props] of [['Category','/categories/7',{category:{name:'Saree'},products:{data:[]}}],['ProductDetails','/product/12',{product:{id:12,name:'Saree',price:4050}}],['Checkout','/checkout',{}]]){const before=pageViews();window.history.pushState({},'',url);trackPage(page(name,url,props));trackPage(page(name,url,props));assert.equal(pageViews()-before,1);console.log('PASS: '+name+' history navigation and remount emit one PageView');}
assert.equal(events('view_item').length,1);assert.equal(events('begin_checkout').length,1);console.log('PASS: Product and checkout ecommerce events remain intact');
const before=pageViews();window.history.replaceState({},'','/categories/7');trackPage(page('Category','/categories/7',{products:[]}));assert.equal(pageViews()-before,1);console.log('PASS: Replace-state navigation emits one PageView');
const revisit=pageViews();window.history.pushState({},'','/product/12');trackPage(page('ProductDetails','/product/12',{product:{id:12,name:'Saree',price:4050}}));assert.equal(pageViews()-revisit,1);console.log('PASS: Revisited product still emits one new PageView');
