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
def check(n,ok,info=""):
    print(("PASS " if ok else "FAIL ")+n)
    if not ok: fails.append(n)
try:
    m=C(base); a=C(base)
    a.req("/login",{"csrf_token":a.tok("/login"),"username":"boss","identifier":"boss","password":PW})
    st,b,_=m.req("/admin/appearance"); check("guest cannot open appearance","Publish" not in b)
    st,b,_=a.req("/admin/appearance"); check("admin sees appearance page",st==200 and "Publish" in b and 'name="accent"' in b)
    st,b,_=a.req("/admin/appearance",{"csrf_token":"bad","accent":"#ff0000"}); check("bad CSRF rejected","--accent:#FF0000" not in a.req("/")[1])
    tk=a.tok("/admin/appearance")
    st,b,_=a.req("/admin/appearance",{"csrf_token":tk,"accent":"#B3261E","accent_dark":"#FF8A80","radius":"round","density":"compact","footer_text":"Hello <b>footer</b>","tagline":"A tagline","custom_css":".x{color:red}"})
    check("publish ok","published" in b)
    st,h,_=m.req("/"); check("accent applied for visitors","--accent:#B3261E" in h and "--radius-panel:18px" in h)
    check("footer text + tagline","Hello footer" in h and 'content="A tagline"' in h and "<b>footer</b>" not in h)
    check("custom css applied",".x{color:red}" in h)
    for bad in ["@import url(x.css);","a{background:url(http://evil/x)}","</style><script>alert(1)</script>","a{color:red"]:
        st,b,_=a.req("/admin/appearance",{"csrf_token":a.tok("/admin/appearance"),"custom_css":bad}); 
        check("rejects bad css: "+bad[:20],"may not contain" in b or "unbalanced" in b)
    st,b,_=a.req("/admin/appearance",{"csrf_token":a.tok("/admin/appearance"),"accent":"red;}body{display:none"}); check("rejects non-hex colour","Invalid colour" in b and "display:none" not in a.req("/")[1])
    st,b,_=a.req("/admin/appearance",{"csrf_token":a.tok("/admin/appearance"),"reset":"1"}); st,h,_=m.req("/")
    check("reset restores defaults","--accent:#1F6F5C" in h and "Hello footer" not in h)
    err=open(tmp+"/s.log").read(); check("no PHP errors",not re.search(r"Fatal|Warning|Notice|Deprecated",err),err[-300:])
finally:
    srv.terminate(); shutil.rmtree(tmp,ignore_errors=True)
sys.exit(1 if fails else 0)
