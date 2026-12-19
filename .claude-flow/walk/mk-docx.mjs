// minimal stored (uncompressed) zip -> valid .docx; no ZipArchive/python on this machine
import fs from 'node:fs'; import zlib from 'node:zlib';
const files = [['[Content_Types].xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>'],
['_rels/.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>'],
['word/document.xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Copyedited walk manuscript r1</w:t></w:r></w:p></w:body></w:document>']];
const u32=(n)=>{const b=Buffer.alloc(4);b.writeUInt32LE(n>>>0);return b},u16=(n)=>{const b=Buffer.alloc(2);b.writeUInt16LE(n);return b};
let out=[],cd=[],off=0;
for(const [name,txt] of files){const d=Buffer.from(txt),n=Buffer.from(name),crc=zlib.crc32(d);
 const lh=Buffer.concat([u32(0x04034b50),u16(20),u16(0),u16(0),u16(0),u16(0x21),u32(crc),u32(d.length),u32(d.length),u16(n.length),u16(0),n,d]);
 cd.push(Buffer.concat([u32(0x02014b50),u16(20),u16(20),u16(0),u16(0),u16(0),u16(0x21),u32(crc),u32(d.length),u32(d.length),u16(n.length),u16(0),u16(0),u16(0),u16(0),u32(0),u32(off),n]));out.push(lh);off+=lh.length;}
const c=Buffer.concat(cd);fs.writeFileSync(process.argv[2],Buffer.concat([...out,c,u32(0x06054b50),u16(0),u16(0),u16(files.length),u16(files.length),u32(c.length),u32(off),u16(0)]));
