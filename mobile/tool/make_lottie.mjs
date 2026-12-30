// Draws the app's Lottie animations: node tool/make_lottie.mjs
// The Nepali chiya glass is the one recurring character.
import fs from 'node:fs';
const hex = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16) / 255).concat(1);
const GLASS = '#C49A6C', TEA = '#D98742', FOAM = '#F0C795', STEAM = '#C9A98A', SPARK = '#E07A1F';
const ease = { i: { x: [0.4], y: [1] }, o: { x: [0.6], y: [0] } };
const still = (k) => ({ a: 0, k });
const keys = (...ks) => ({ a: 1, k: ks.map(([t, s], n) => ({ t, s: Array.isArray(s) ? s : [s], ...(n < ks.length - 1 ? ease : {}) })) });
const shape = (pts, closed = true) => ({ c: closed, v: pts.map((p) => [p[0], p[1]]), i: pts.map((p) => [p[2] ?? 0, p[3] ?? 0]), o: pts.map((p) => [p[4] ?? 0, p[5] ?? 0]) });
const path = (s) => ({ ty: 'sh', ks: still(s) });
const morph = (...ks) => ({ ty: 'sh', ks: { a: 1, k: ks.map(([t, s], n) => ({ t, s: [s], ...(n < ks.length - 1 ? { i: { x: 0.4, y: 1 }, o: { x: 0.6, y: 0 } } : {}) })) } });
const fill = (c, o = 100) => ({ ty: 'fl', c: still(hex(c)), o: still(o), r: 1 });
const stroke = (c, w, o = still(100)) => ({ ty: 'st', c: still(hex(c)), o, w: still(w), lc: 2, lj: 2 });
const trim = (s, e) => ({ ty: 'tm', s, e, o: still(0), m: 1 });
const tr = (o = {}) => ({ ty: 'tr', p: still([0, 0]), a: still([0, 0]), s: still([100, 100]), r: still(0), o: still(100), ...o });
const group = (items, t) => ({ ty: 'gr', it: [...items, tr(t)] });
const layer = (ind, shapes, ks = {}, end) => ({ ddd: 0, ind, ty: 4, sr: 1, ks: { o: still(100), r: still(0), p: still([100, 100, 0]), a: still([100, 100, 0]), s: still([100, 100, 100]), ...ks }, ao: 0, shapes, ip: 0, op: end, st: 0, bm: 0 });
const save = (name, end, layers) => fs.writeFileSync(new URL(`../assets/lottie/${name}.json`, import.meta.url), JSON.stringify({ v: '5.9.0', fr: 60, ip: 0, op: end, w: 200, h: 200, nm: name, ddd: 0, assets: [], layers }));

// Tumbler: wide rim, narrow thick base.
const x = (y) => 34 - ((y - 78) / 88) * 9; // half width at height y
const outline = shape([[100 - 34, 78], [100 + 34, 78], [100 + 25, 160, 0, 0, -0.6, 5], [100 + 19, 166, 3, 0], [100 - 19, 166, 0, 0, -3, 0], [100 - 25, 160, 0.6, 5]]);
const tea = (top) => shape([[100 - x(top) + 5, top], [100 + x(top) - 5, top], [100 + 21, 154, 0, 0, -0.5, 3], [100 + 17, 158, 2, 0], [100 - 17, 158, 0, 0, -2, 0], [100 - 21, 154, 0.5, 3]]);
const foam = (top) => shape([[100 - x(top) + 5, top], [100 + x(top) - 5, top], [100 + x(top) - 5.6, top + 6], [100 - x(top) + 5.6, top + 6]]);
const ribs = () => [-12, 0, 12].map((d) => group([path(shape([[100 + d * 1.1, 128], [100 + d, 154]], false)), stroke('#FFFFFF', 3, still(35))]));
const glass = () => [group([path(outline), stroke(GLASS, 5)])];
const full = () => [...glass(), ...ribs(), group([path(foam(90)), fill(FOAM)]), group([path(tea(90)), fill(TEA)])];
const wisp = (px, start, end) => group([
  path(shape([[px, 68, 0, 0, -10, -10], [px, 44, 10, 10, -10, -10], [px, 20, 8, 8]], false)), stroke(STEAM, 5),
  trim(keys([start, 0], [start + 50, 0], [start + 100, 100]), keys([start, 0], [start + 50, 100], [start + 100, 100])),
], { o: still(85) });

save('steam', 150, [layer(1, [wisp(86, 0), wisp(100, 25), wisp(114, 48)], {}, 150), layer(2, full(), {}, 150)]);

save('loading', 100, [
  layer(1, [...glass(), ...ribs(), group([morph([0, foam(150)], [60, foam(90)], [100, foam(150)]), fill(FOAM)]), group([morph([0, tea(150)], [60, tea(90)], [100, tea(150)]), fill(TEA)])], {}, 100),
]);

save('empty', 160, [
  layer(1, [...glass(), ...ribs().map((r) => r), group([path(tea(150)), fill(TEA)])],
    { a: still([100, 166, 0]), p: still([100, 166, 0]), r: keys([0, 0], [30, -7], [65, 6], [100, -3], [130, 0], [160, 0]) }, 160),
  layer(2, [group([path(shape([[58, 172], [142, 172]], false)), stroke(GLASS, 4, still(45))])], {}, 160),
]);

const spark = (a, d) => { const c = Math.cos(a), s = Math.sin(a); return group([path(shape([[100 + c * 16, 62 + s * 16], [100 + c * d, 62 + s * d]], false)), stroke(SPARK, 5), trim(keys([26, 0], [36, 0], [56, 100]), keys([26, 0], [46, 100], [56, 100]))]); };
save('cheers', 110, [
  layer(1, [-2.7, -2.15, -1.57, -0.99, -0.44].map((a, i) => spark(a, i % 2 ? 46 : 38)), {}, 110),
  layer(2, full(), { a: still([100, 166, 0]), s: still([72, 72, 100]), p: keys([0, [22, 178, 0]], [28, [68, 160, 0]], [44, [62, 160, 0]], [110, [62, 160, 0]]), r: keys([0, -8], [28, 13], [44, 8], [110, 8]) }, 110),
  layer(3, full(), { a: still([100, 166, 0]), s: still([72, 72, 100]), p: keys([0, [178, 178, 0]], [28, [132, 160, 0]], [44, [138, 160, 0]], [110, [138, 160, 0]]), r: keys([0, 8], [28, -13], [44, -8], [110, -8]) }, 110),
]);
