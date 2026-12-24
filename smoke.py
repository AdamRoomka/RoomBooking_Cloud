"""HTTP test using only Python standard library. Requires dedicated test database."""
import urllib.request, urllib.parse, http.cookiejar, re, os
from datetime import datetime, timedelta
BASE=os.getenv("TEST_URL","http://127.0.0.1:8080")
session=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get():
    return session.open(BASE+"/",timeout=10).read().decode()
def post(action, **fields):
    page=get()
    token=re.search(r'name="csrf" value="([a-f0-9]+)"',page).group(1)
    data=urllib.parse.urlencode(dict(action=action,csrf=token,**fields)).encode()
    return session.open(BASE+"/",data,timeout=10).read().decode()
assert "RoomBooking" in get()
email="test@example.invalid"
password="example-test-only-123"
assert "Konto utworzone" in post("register",name="Test",email=email,password=password)
assert "Zalogowano" in post("login",email=email,password=password)
start=(datetime.now()+timedelta(days=2)).strftime("%Y-%m-%dT10:00")
end=(datetime.now()+timedelta(days=2)).strftime("%Y-%m-%dT11:00")
assert "Rezerwacja została utworzona" in post("reserve",room=1,start=start,end=end)
assert "już zarezerwowana" in post("reserve",room=1,start=start,end=end)
assert "Wylogowano" in post("logout")
print("smoke: rejestracja, logowanie, rezerwacja, konflikt, wylogowanie – OK")
