// Bullet Blitz 3D service worker: lets the game open fast and work offline
const V="bb3-v5",PRE=["assets/three.min.js","assets/lobby_background.webp","assets/app_icon_192.webp"];
self.addEventListener("install",e=>{e.waitUntil(caches.open(V).then(c=>Promise.all(PRE.map(u=>c.add(u).catch(()=>{})))).then(()=>self.skipWaiting()))});
self.addEventListener("activate",e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
self.addEventListener("fetch",e=>{
 const r=e.request,u=new URL(r.url);
 if(r.method!=="GET"||u.origin!==location.origin||u.search.indexOf("api=")>-1)return;
 if(r.mode==="navigate"){
  e.respondWith(fetch(r).then(res=>{const cp=res.clone();caches.open(V).then(c=>c.put(r,cp));return res})
   .catch(()=>caches.match(r).then(m=>m||caches.match("./")).then(m=>m||caches.match("index.php")).then(m=>m||caches.match("index.html"))));
  return}
 if(u.pathname.indexOf("/assets/")>-1){
  e.respondWith(caches.open(V).then(c=>c.match(r).then(m=>{const f=fetch(r).then(res=>{if(res.ok)c.put(r,res.clone());return res}).catch(()=>m);return m||f})))}
});
