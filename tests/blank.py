import json,glob,os,sys
from PIL import Image
here=os.path.dirname(os.path.abspath(__file__))
for lab in [a for a in sys.argv[1:] if a not in('-f','-y')]:
    d=os.path.join(here,'w_'+lab); j=json.load(open(d+'/t.json')); T=j['T']; ph=j['dev']=='phone'; res=[]
    for i,(t,y) in enumerate(T):
        im=Image.open('%s/%04d.jpg'%(d,i)).convert('L'); w,h=im.size
        im=im.crop((4,int(h*.14),w-12,int(h*(.84 if ph else .98)))); w,h=im.size; px=im.load()
        res.append(sum(1 for r in range(h) if max(px[x,r] for x in range(0,w,3))-min(px[x,r] for x in range(0,w,3))<9)/h)
    dur=[(T[i+1][0]-T[i][0]) if i+1<len(T) else 0 for i in range(len(T))]
    full=sum(x for x,b in zip(dur,res) if b>.95); half=sum(x for x,b in zip(dur,res) if b>.6)
    run=best=0
    for x,b in zip(dur,res):
        run=run+x if b>.6 else 0; best=max(best,run)
    worst=sorted(((round(b,2),i,round(T[i][0]-T[0][0],1)) for i,b in enumerate(res)),reverse=True)[:3]
    if '-y' in sys.argv: print('   white at y:',[T[i][1] for i,b in enumerate(res) if b>.95][::3])
    r=json.loads(j['r']) if j.get('r') else None
    print(f"{lab:22} frames {len(T):4} | all blank {full:.2f}s | >60% blank {half:.2f}s, longest {best:.2f}s | worst {worst} | ads {r and r['ads']} y {r and r['y']}/{r and r['H']} freezes {r and [x[:3]+[[s[0],s[1],s[-1] or s[-2]] for s in (x[3] if len(x)>3 else [])[:1]] for x in r['F'][:4]]} warm {r and r.get('warm')}")
    if r and '-f' in sys.argv: print('   ',r.get('fonts'),r.get('woff'))