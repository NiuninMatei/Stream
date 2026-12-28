"""Desenează coperta jocului demonstrativ „Lumina Deltei” (coperta-demo.jpg, 600x800).

Rulare: python -I resources/demo/coperta-demo.py <iesire.jpg>

Un degrade, un disc, o siluetă de munți și două rânduri de text, scrise cu fonturile
Segoe UI Bold și Segoe UI, livrate cu Windows. Cu versiunea Pillow din
resources/requirements.txt, rezultatul iese identic octet cu octet cu coperta-demo.jpg.
Autor: Claude (asistent AI, Anthropic)
"""
import sys
from PIL import Image, ImageDraw, ImageFont
w,h=600,800
img=Image.new('RGB',(w,h))
d=ImageDraw.Draw(img)
for y in range(h):
    t=y/h
    d.line([(0,y),(w,y)],fill=(int(20+60*t),int(30+20*t),int(70+100*(1-t))))
d.ellipse([170,180,430,440],fill=(240,190,90))
d.polygon([(0,800),(0,560),(150,470),(300,560),(450,450),(600,540),(600,800)],fill=(25,35,45))
try:
    f=ImageFont.truetype('C:/Windows/Fonts/segoeuib.ttf',54); f2=ImageFont.truetype('C:/Windows/Fonts/segoeui.ttf',28)
except Exception:
    f=f2=ImageFont.load_default()
d.text((300,620),'Lumina Deltei',font=f,fill=(255,255,255),anchor='mm')
d.text((300,680),'joc demonstrativ',font=f2,fill=(220,220,220),anchor='mm')
img.save(sys.argv[1],'JPEG',quality=88)
