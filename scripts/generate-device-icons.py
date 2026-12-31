#!/usr/bin/env python3
"""Generate detailed, scalable isometric hardware illustrations using only the standard library."""
from pathlib import Path
from math import sin, cos, pi
from html import escape
import json

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'assets/img/devices'
OUT.mkdir(parents=True,exist_ok=True)
def project(x,y,z): return (x+.58*y, .28*x-.40*y-z)
def fmt(p): return f'{p[0]:.2f},{p[1]:.2f}'
class Drawing:
 def __init__(self): self.parts=[];self.points=[]
 def poly(self,pts,fill,stroke='none',sw=.65,opacity=1):
  p=[project(*v) for v in pts];self.points.extend(p)
  self.parts.append(f'<polygon points="{" ".join(map(fmt,p))}" fill="{fill}" stroke="{stroke}" stroke-width="{sw}" opacity="{opacity}" stroke-linejoin="round"/>')
 def line(self,pts,color='#647480',sw=.7,opacity=1):
  p=[project(*v) for v in pts];self.points.extend(p)
  self.parts.append(f'<polyline points="{" ".join(map(fmt,p))}" fill="none" stroke="{color}" stroke-width="{sw}" opacity="{opacity}" stroke-linecap="round" stroke-linejoin="round"/>')
 def face(self,x,y,z,w,h,fill,stroke='none',sw=.45):
  self.poly([(x,y,z),(x+w,y,z),(x+w,y,z+h),(x,y,z+h)],fill,stroke,sw)
 def top(self,x,y,z,w,d,fill,stroke='none',sw=.4):
  self.poly([(x,y,z),(x+w,y,z),(x+w,y+d,z),(x,y+d,z)],fill,stroke,sw)
 def box(self,x,y,z,w,d,h,style='dark'):
  colors={'dark':('url(#darkTop)','#222b34','#141d26','#0b131b'),
          'silver':('url(#silverTop)','url(#silverFront)','#74838e','#485964'),
          'white':('url(#whiteTop)','url(#whiteFront)','#a3b1ba','#74838d'),
          'black':('url(#darkTop)','url(#darkFront)','#18212b','#101821'),
          'red':('url(#darkTop)','#41292b','#261e25','#15151b')}
  top,front,side,edge=colors[style]
  self.poly([(x+w,y,z),(x+w,y+d,z),(x+w,y+d,z+h),(x+w,y,z+h)],side,edge)
  self.face(x,y,z,w,h,front,edge)
  self.top(x,y,z+h,w,d,top,edge)
 def disc(self,x,y,z,r,fill,stroke='none',n=32):
  self.poly([(x+r*cos(2*pi*i/n),y+r*sin(2*pi*i/n),z) for i in range(n)],fill,stroke)
 def cylinder(self,x,y,z,r,h,style='white'):
  side={'white':'#9aaab5','silver':'#71828d','dark':'#26323e'}[style]
  for i in range(32):
   a,b=2*pi*i/32,2*pi*(i+1)/32
   shade=side
   self.poly([(x+r*cos(a),y+r*sin(a),z),(x+r*cos(b),y+r*sin(b),z),
              (x+r*cos(b),y+r*sin(b),z+h),(x+r*cos(a),y+r*sin(a),z+h)],shade,'none',0)
  self.disc(x,y,z+h,r,'url(#whiteTop)' if style=='white' else 'url(#darkTop)','#788892')
 def led(self,x,y,z,color='#49e3a2',size=1.2):
  self.face(x,y,z,size,size,color,'#14202a',.25)
 def vents(self,x,y,z,w,d,n=9):
  for i in range(n):
   xx=x+(w/n)*i
   self.top(xx,y,z,.6,d,'#25333f')
 def ports(self,x,y,z,w,h,n,rows=1):
  gap=w/n
  for row in range(rows):
   for i in range(n):
    xx=x+i*gap+.35;zz=z+row*(h/rows)+.4
    ww=max(.65,gap-.8);hh=h/rows-.8
    self.face(xx,y,zz,ww,hh,'#101921','#697987',.42)
    if ww>2.2:
     self.face(xx+.45,y-.04,zz+.4,ww-.9,.55,'#ab874d')
 def finish(self):
  if not self.points:return ''
  xs=[p[0] for p in self.points];ys=[p[1] for p in self.points]
  x0,x1,y0,y1=min(xs),max(xs),min(ys),max(ys)
  scale=min(108/max(1,x1-x0),76/max(1,y1-y0))
  tx=60-scale*(x0+x1)/2;ty=43-scale*(y0+y1)/2
  defs='''<defs>
  <linearGradient id="darkTop" x2=".8" y2="1"><stop stop-color="#637482"/><stop offset=".48" stop-color="#3c4b59"/><stop offset="1" stop-color="#26333f"/></linearGradient>
  <linearGradient id="darkFront" x2="0" y2="1"><stop stop-color="#354450"/><stop offset="1" stop-color="#1a2530"/></linearGradient>
  <linearGradient id="silverTop" x2=".85" y2="1"><stop stop-color="#e1e8ed"/><stop offset=".48" stop-color="#b7c4ce"/><stop offset="1" stop-color="#8f9eab"/></linearGradient>
  <linearGradient id="silverFront" x2="0" y2="1"><stop stop-color="#a9b8c4"/><stop offset="1" stop-color="#6f808e"/></linearGradient>
  <linearGradient id="whiteTop" x2=".8" y2="1"><stop stop-color="#ffffff"/><stop offset=".6" stop-color="#e2e9ee"/><stop offset="1" stop-color="#bdcbd4"/></linearGradient>
  <linearGradient id="whiteFront" x2="0" y2="1"><stop stop-color="#dce5eb"/><stop offset="1" stop-color="#a0b0bc"/></linearGradient>
  <linearGradient id="screen" x2="1" y2="1"><stop stop-color="#142d47"/><stop offset=".45" stop-color="#28698a"/><stop offset=".72" stop-color="#54a7b4"/><stop offset="1" stop-color="#1d4d69"/></linearGradient>
  <radialGradient id="shadow"><stop stop-color="#101b28" stop-opacity=".26"/><stop offset="1" stop-color="#101b28" stop-opacity="0"/></radialGradient>
  </defs>'''
  return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 90" role="img">{defs}<ellipse cx="60" cy="80" rx="52" ry="8" fill="url(#shadow)"/><g transform="translate({tx:.3f} {ty:.3f}) scale({scale:.4f})">' + ''.join(self.parts)+'</g></svg>'

def desktop(d):
 d.box(49,8,1,18,20,31,'dark')
 for z in range(7,22,3):d.face(52,7.95,z,12,.7,'#657685')
 d.led(62,7.9,26)
 d.box(9,5,0,30,18,2,'silver')
 d.box(20,11,2,7,6,13,'silver')
 d.box(1,6,14,44,5,30,'black')
 d.face(3,5.96,17,40,25,'url(#screen)','#0a1722',.7)
 d.poly([(4,5.9,40),(28,5.9,40),(5,5.9,20)],'#b8ebf4','none',0,.14)
 d.led(40,5.9,15,'#65dfa9',.85)
def laptop(d):
 d.box(0,0,0,52,34,2.3,'silver')
 d.top(4,13,2.42,44,17,'#35434d','#788994')
 for row in range(4):
  for col in range(12):
   d.top(5+col*3.5,14+row*3.8,2.5,2.8,2.8,'#82919c')
 d.top(19,3,2.45,15,7,'#8595a2','#637481')
 d.box(0,31,2.3,52,2.1,32,'black')
 d.face(2,30.96,5,48,27,'url(#screen)','#122332',.5)
 d.poly([(3,30.9,30),(29,30.9,30),(4,30.9,8)],'#c4f4ff','none',0,.16)
def server(d):
 for z in [0,11,22]:
  d.box(0,0,z,58,30,10,'silver')
  d.face(1,-.03,z+1,56,7,'#303b46','#26323b')
  for x in [3,13,23]:
   d.face(x,-.08,z+2,8,4,'#556572','#17232d')
   d.face(x+1,-.12,z+3,5,.65,'#899aa6')
  for x in range(35,52,2):d.face(x,-.08,z+2,.75,4,'#111c26')
  d.led(54,-.1,z+4,'#5ce3a2',1.1)
 d.vents(9,7,32.02,39,16,13)
def switch(d,n):
 w=65;dep=29;h=9 if n<=8 else 11
 d.box(0,0,0,w,dep,h,'silver' if n==5 else 'dark')
 rows=2 if n>8 else 1
 d.ports(4,-.05,1.5,53,h-3,n//rows if rows==2 else n,rows)
 d.led(60,-.1,h-3,'#53df9d',1.3)
 d.vents(10,8,h+.03,45,12,19)
 d.line([(2,1,h+.06),(62,1,h+.06)],'#aab9c5',.6,.7)
def antenna(d,x,y,z,height):
 d.cylinder(x,y,z,1.6,2.2,'dark')
 d.box(x-.85,y-.8,z+2.1,1.7,1.6,height,'black')
 d.line([(x-.45,y-1,z+3),(x-.45,y-1,z+height+1)],'#697887',.45)
def router(d,kind):
 w,dep,h=(52,28,8) if kind=='home' else (64,31,11 if kind=='branch' else 14)
 d.box(0,0,0,w,dep,h,'black' if kind=='home' else 'dark')
 if kind=='home':
  for x in [3,48]:antenna(d,x,24,h,25)
  d.ports(8,-.06,1.7,28,4.7,4)
  for x in [40,43,46]:d.led(x,-.08,3.2)
 else:
  d.ports(4,-.06,1.5,w-13,6 if kind=='branch' else 9,4 if kind=='branch' else 12,1 if kind=='branch' else 2)
  d.led(w-5,-.1,4)
 d.vents(11,6,h+.03,w-22,13,15)
def access(d,kind):
 if kind=='outdoor':
  d.box(6,3,0,30,11,34,'white')
  d.face(9,2.95,4,24,25,'url(#whiteFront)','#a0aeb8')
  antenna(d,8,10,34,19);antenna(d,34,10,34,19)
  d.led(19,2.9,6,'#46bca1',1.5)
 else:
  r=22 if kind=='indoor' else 26
  d.cylinder(0,0,0,r,3,'silver');d.cylinder(0,0,3,r-1,5,'white')
  d.disc(0,0,8.05,r-3,'url(#whiteTop)','#c4ced5')
  d.disc(0,0,8.1,2.5,'#b9c7d1')
  d.disc(0,0,8.15,1.2,'#42bfa2')
  if kind=='high':
   for i in range(18):
    a=2*pi*i/18
    d.line([(19*cos(a),19*sin(a),8.12),(21*cos(a),21*sin(a),8.12)],'#9aaab5',.7)
def firewall(d):
 d.box(0,0,0,60,30,12,'red')
 d.face(3,-.05,2,12,8,'#252c34','#6d5556')
 d.poly([(6,-.1,8),(9,-.1,9),(12,-.1,8),(11,-.1,5),(9,-.1,3),(7,-.1,5)],'#df6259','#963d3b',.4)
 d.ports(20,-.06,2,32,7,6)
 d.led(55,-.1,5,'#53df9d',1.3)
 d.vents(9,7,12.02,42,16,15)

models=json.loads((ROOT/'config/device-models.json').read_text())
for name,spec in models.items():
 d=Drawing();typ=spec['type']
 if typ=='pc':desktop(d)
 elif typ=='laptop':laptop(d)
 elif typ=='server':server(d)
 elif typ=='switch':switch(d,spec['ports'])
 elif typ=='router':router(d,name.removeprefix('router_'))
 elif typ=='accesspoint':access(d,name.removeprefix('ap_'))
 elif typ=='firewall':firewall(d)
 (OUT/(name+'.svg')).write_text(d.finish()+'\n')
print(f'Generated {len(models)} device illustrations in {OUT}')
