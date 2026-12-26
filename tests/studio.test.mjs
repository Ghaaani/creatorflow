import test from 'node:test';
import assert from 'node:assert/strict';
import {existsSync} from 'node:fs';
import {samples, cost, sizes} from '../docs/campaign.js';
import {normalizeHex, contrast, textOn} from '../docs/brand.js';
import {parsePrice} from '../docs/money.js';
test('All presets ship a photo, 3 languages and a readable color',()=>{
 assert.equal(samples.length,8);
 for(const [file,,,copy,,color] of samples){
  assert.ok(existsSync(new URL('../docs/images/'+file+'.webp',import.meta.url)));
  assert.equal(copy.split('|').length,3);
  assert.ok(normalizeHex(color));assert.ok(contrast(color,textOn(color))>4.5);
 }
});
test('Local prices and omitted fields',()=>{
 assert.equal(parsePrice('1 300,50'),1300.5);
 assert.ok(Number.isNaN(parsePrice('3.999')));
 assert.equal(cost({price:'',currency:'MAD'},'fr'),'');
 assert.equal(cost({price:'60.50',currency:'MAD'},'fr'),'60,50 MAD');
});
test('Supported heights',()=>assert.deepEqual(sizes,[1350,1080,1920]));
