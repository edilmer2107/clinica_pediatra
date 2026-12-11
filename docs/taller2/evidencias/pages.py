import json,subprocess,sys,re
pdf,tocf=sys.argv[1],sys.argv[2]
toc=json.load(open(tocf))
n=int(re.search(r'Pages:\s+(\d+)',subprocess.run(['pdfinfo',pdf],capture_output=True,text=True).stdout).group(1))
pages=[subprocess.run(['pdftotext','-layout','-f',str(i),'-l',str(i),pdf,'-'],capture_output=True,text=True).stdout for i in range(1,n+1)]
norm=lambda s:re.sub(r'\s+',' ',s).strip()
start=next(i for i,p in enumerate(pages) if 'Índice de figuras' in p)+1
out={}
for e in toc:
    if e['kind'] in('tab','fig'):
        k=e['key']
        for i in range(start,n):
            if any(norm(l)==k for l in pages[i].splitlines()): out[k]=i+1;break
    else:
        t=norm(e['text'])[:45]
        for i in range(start,n):
            if t in norm(pages[i]): out[e['text']]=i+1;break
miss=[e.get('key',e['text']) for e in toc if e.get('key',e['text']) not in out]
print('missing',miss); json.dump(out,open(sys.argv[3],'w'),ensure_ascii=False)
