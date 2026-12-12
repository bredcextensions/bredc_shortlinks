// Run with Node and jsqr installed as a test-only dependency.
const assert = require('node:assert/strict');
const jsQR = require('jsqr');
const fs = require('node:fs');
const vm = require('node:vm');
const field = {value: 'https://example.org/link/abc123', closest: () => card};
let pixels, copied;
const canvas = {
    getContext() {
        const n = this.width;
        pixels = new Uint8ClampedArray(4*n*n);
        return {fillRect(x,y,w,h) {
            for (let row=y;row<y+h;row++) {
                for(let col=x;col<x+w;col++) {
                    const i=4*(row*n+col);
                    pixels.fill(this.fillStyle==='#fff'?255:0,i,i+3);
                    pixels[i+3]=255;
                }
            }
        }};
    },
    toDataURL() { return 'data:image/png'; }
};
const button = () => ({addEventListener(event, listener){this.click=listener},setAttribute(){},dataset:{}});
const controls = {
    '[data-copy]':button(), '[data-qr]':button(), '[role=status]':{},
    '[data-image]':{hidden:true,querySelector:s=>s==='a'?{}:null,prepend(){}}
};
const card = {querySelector:s=>controls[s]};
const ctx = vm.createContext({URL,document:{querySelectorAll:()=>[field],createElement:()=>canvas},
    navigator:{clipboard:{writeText:s=>copied=s}}});
for(const file of ['qrcode','dashboard']) {
    vm.runInContext(fs.readFileSync(__dirname+'/../src/media/'+file+'.js','utf8'),ctx);
}
controls['[data-qr]'].click();
controls['[data-copy]'].click();
assert.equal(copied,field.value);
assert.equal(jsQR(pixels,canvas.width,canvas.height).data,field.value);
console.log('QR round trip and copy passed');
