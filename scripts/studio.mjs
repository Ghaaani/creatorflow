import {cpSync, mkdirSync} from "node:fs";
import {fileURLToPath} from "node:url";
const dir=path=>fileURLToPath(new URL("../"+path,import.meta.url));
mkdirSync(dir("public/studio"),{recursive:true});
for(const name of ["campaign.js","money.js","brand.js","studio.js","studio.css","index.html","mark.svg","images","fonts"])cpSync(dir("docs/"+name),dir("public/studio/"+name),{recursive:true});
