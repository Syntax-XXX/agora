import os,re,shutil,socket,subprocess,sys,tempfile,time,urllib.parse,urllib.request,http.cookiejar
ROOT=os.path.abspath(os.path.join(os.path.dirname(__file__),"..","..")); PW="Sup3r-Secret!pw"
class C:
    def __init__(s,b): s.b=b; s.o=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def req(s,p,d=None):
        d=urllib.parse.urlencode(d).encode() if d is not None else None
        try: r=s.o.open(s.b+p,d,timeout=15); return r.status,r.read().decode(),r.geturl()
        except urllib.error.HTTPError as e: return e.code,e.read().decode(),p
    def tok(s,p): return re.search(r'name="csrf_token" value="([^"]+)"',s.req(p)[1]).group(1)
tmp=tempfile.mkdtemp(); app=tmp+"/app"
shutil.copytree(ROOT,app,ignore=shutil.ignore_patterns(".git",".devteam","storage","extensions"))
os.makedirs(app+"/storage",exist_ok=True)
subprocess.run(["php","bin/moothold","install","--name","T","--admin-user","boss","--admin-email","b@example.org","--admin-password-stdin","--flavor","bare"],cwd=app,input=PW+"\n",text=True,capture_output=True)
s=socket.socket(); s.bind(("127.0.0.1",0)); port=s.getsockname()[1]; s.close()
log=open(tmp+"/s.log","w")
srv=subprocess.Popen(["php","-S",f"127.0.0.1:{port}","-t","public","public/serve.php"],cwd=app,stdout=log,stderr=log); time.sleep(1.2)
base=f"http://127.0.0.1:{port}"
fails=[]
def check(n,ok):
    print(("PASS " if ok else "FAIL ")+n)
    if not ok: fails.append(n)
try:
    a=C(base); a.req("/login",{"csrf_token":a.tok("/login"),"username":"boss","identifier":"boss","password":PW})
    st,b,_=a.req("/"); check("english empty state by default","No threads yet" in b or "Create a category first" in b)
    a.req("/admin/categories",{"csrf_token":a.tok("/admin/categories"),"action":"create","name":"Allgemeines","description":"x","color":"#2d6a4f"})
    a.req("/new",{"csrf_token":a.tok("/new"),"action":"new_thread","title":"Hallo Welt","content":"erster **Post**","category_id":"1"})
    st,b,_=a.req("/"); check("category sidebar counts its thread",bool(re.search(r'category-name">Allgemeines</span>\s*<span class="category-count">1<',b)))
    st,b,_=a.req("/t/1"); check("post permalink shows number",'href="#post-1"' in b and '>#1<' in b)
    a.req("/admin/settings",{"csrf_token":a.tok("/admin/settings"),"forum_name":"T","language":"de"})
    st,b,_=a.req("/"); check("German UI after switching language","Neueste" in b or "Kategorien" in b)
    st,b,_=a.req("/admin/settings"); check("language select present",'name="language"' in b)
    err=open(tmp+"/s.log").read(); check("no PHP errors",not re.search(r"Fatal|Warning|Notice|Deprecated",err))
finally:
    srv.terminate(); shutil.rmtree(tmp,ignore_errors=True)
sys.exit(1 if fails else 0)
