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
srv=subprocess.Popen(["php","-S",f"127.0.0.1:{port}","-t","public","public/serve.php"],cwd=app,stdout=log,stderr=log); time.sleep(1.2)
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
    a=C(base); login(a,"boss")
    # invite mode: arbitrary code must fail
    settings(a,registration_mode="invite")
    c=C(base); reg(c,"mallory",invite_code="whatever"); check("invite mode rejects a made-up code",not login(C(base),"mallory"))
    st,b,_=a.req("/admin/invites",{"csrf_token":a.tok("/admin/invites"),"max_uses":"1","days":"7","note":"t"})
    code=re.search(r"/register\?invite=([0-9a-f]{16})",b); check("invite created and listed",bool(code))
    code=code.group(1) if code else "x"
    c=C(base); reg(c,"bob",invite_code=code); check("valid invite registers",login(C(base),"bob"))
    c=C(base); reg(c,"carl",invite_code=code); check("single-use invite cannot be reused",not login(C(base),"carl"))
    st,b,_=C(base).req("/register?invite="+code); check("register page shows invite field","invite_code" in b)
    # approval mode
    settings(a,registration_mode="approval")
    c=C(base); reg(c,"dora"); check("approval mode: pending user cannot log in",not login(C(base),"dora"))
    st,b,_=a.req("/admin/users"); check("admin sees Approve button",">Approve<" in b)
    uid=re.search(r"/admin/users/action/(\d+)\"[^>]*>(?:(?!</form>).)*value=\"approve\"",b,re.S)
    if uid: a.req(f"/admin/users/action/{uid.group(1)}",{"csrf_token":a.tok("/admin/users"),"action":"approve"})
    check("approved user can log in",login(C(base),"dora"))
    # honeypot + question
    settings(a,registration_mode="public",signup_question="3+4?",signup_answer="7")
    c=C(base); reg(c,"eve",signup_reply="8"); check("wrong answer rejected",not login(C(base),"eve"))
    c=C(base); reg(c,"fay",signup_reply="7"); check("right answer registers",login(C(base),"fay"))
    settings(a,registration_mode="public")
    c=C(base); reg(c,"bot1",website="http://spam"); check("honeypot blocks bot",not login(C(base),"bot1"))
    # word filter + link limit
    settings(a,word_filter="viagra\nbadword",new_user_link_limit="1")
    a.req("/admin/categories",{"csrf_token":a.tok("/admin/categories"),"action":"create","name":"G","description":"x","color":"#2d6a4f"})
    g=C(base); login(g,"fay")
    def post(c,title,content): return c.req("/new",{"csrf_token":c.tok("/new"),"action":"new_thread","title":title,"content":content,"category_id":"1"})
    st,b,_=post(g,"Hello there","buy VIAGRA now"); check("word filter blocks (case-insensitive)","not allowed" in b)
    st,b,_=post(g,"Hello there","see http://a.com and http://b.com"); check("link limit blocks new member","at most 1 link" in b)
    st,b,_=post(g,"Hello there","one http://a.com link only"); check("one link passes",g.req("/")[1].count("Hello there")>0)
    h=g.req("/")[1]; check("rejected posts were not created","VIAGRA" not in h and "b.com" not in h)
    st,b,_=a.req("/admin/invites"); check("invites page ok for admin",st==200)
    st,b,_=C(base).req("/admin/invites"); check("invites page hidden from guests","Create invite" not in b)
    err=open(tmp+"/s.log").read(); check("no PHP errors",not re.search(r"Fatal|Warning|Notice|Deprecated",err),err[-300:])
finally:
    srv.terminate(); shutil.rmtree(tmp,ignore_errors=True)
sys.exit(1 if fails else 0)
