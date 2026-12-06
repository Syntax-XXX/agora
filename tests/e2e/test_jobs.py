import os,re,shutil,socket,subprocess,sys,tempfile,time,urllib.parse,urllib.request,http.cookiejar
ROOT=os.path.abspath(os.path.join(os.path.dirname(__file__),"..","..")); PW="Sup3r-Secret!pw"
class C:
    def __init__(s,b): s.b=b; s.o=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def req(s,p,d=None):
        d=urllib.parse.urlencode(d).encode() if d is not None else None
        try: r=s.o.open(s.b+p,d,timeout=15); return r.status,r.read().decode(),r.geturl()
        except urllib.error.HTTPError as e: return e.code,e.read().decode(),p
    def tok(s,p):
        r=s.req(p); m=re.search(r'name="csrf_token" value="([^"]+)"',r[1])
        if not m: print("NO TOKEN",p,r[0],r[2],r[1][:300]); return ""
        return m.group(1)
tmp=tempfile.mkdtemp(); app=tmp+"/app"
shutil.copytree(ROOT,app,ignore=shutil.ignore_patterns(".git",".devteam","storage","extensions"))
os.makedirs(app+"/storage",exist_ok=True)
subprocess.run(["php","bin/moothold","install","--name","T","--admin-user","boss","--admin-email","b@example.org","--admin-password-stdin","--flavor","bare"],cwd=app,input=PW+"\n",text=True,capture_output=True)
s=socket.socket(); s.bind(("127.0.0.1",0)); port=s.getsockname()[1]; s.close()
log=open(tmp+"/s.log","w")
srv=subprocess.Popen(["env","MOOTHOLD_MAIL_LOG_ONLY=1","php","-S",f"127.0.0.1:{port}","-t","public","public/serve.php"],cwd=app,stdout=log,stderr=log); time.sleep(1.2)
base=f"http://127.0.0.1:{port}"
fails=[]
def check(n,ok,info=""):
    print(("PASS " if ok else "FAIL ")+n)
    if not ok: fails.append(n)
def reg(c,name,**extra):
    d={"csrf_token":c.tok("/register"),"username":name,"email":name+"@example.org","password":PW,"password_confirm":PW,"terms":"1"}; d.update(extra)
    return c.req("/register",d)
def login(c,name,pw=PW):
    c.req("/login",{"csrf_token":c.tok("/login"),"username":name,"identifier":name,"password":pw})
    return "/login" not in c.req("/new")[2]
def settings(a,**kw):
    d={"csrf_token":a.tok("/admin/settings"),"forum_name":"T"}; d.update(kw); return a.req("/admin/settings",d)
try:
    a=C(base); check("admin login",login(a,"boss"))
    st,b,_=a.req("/admin/jobs"); check("jobs page ok",st==200 and "Recent jobs" in b)
    st,b,_=a.req("/admin/jobs",{"csrf_token":a.tok("/admin/jobs"),"do":"test"}); check("test mail processed","processed" in b,b[-400:])
    st,b,_=a.req("/admin/jobs"); check("job listed as completed","send_email" in b and "Completed: 1" in b)
    mails=os.listdir(app+"/storage/mail") if os.path.isdir(app+"/storage/mail") else []; check("mail delivered/logged",len(mails)==1)
    st,b,_=a.req("/admin/jobs",{"do":"run"}); check("POST without CSRF refused",st==403)
    st,b,_=C(base).req("/admin/jobs"); check("jobs page hidden from guests","Recent jobs" not in b)
    err=open(tmp+"/s.log").read(); check("no PHP errors",not re.search(r"Fatal|Warning|Notice|Deprecated",err),err[-300:])
finally:
    srv.terminate(); shutil.rmtree(tmp,ignore_errors=True)
sys.exit(1 if fails else 0)
