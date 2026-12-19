<?php
$d = base_path(".planning/phases/03-publication/fixtures");
$pdf = Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>Walk final article</h1><p>Real PDF fixture r1.</p>')->output();
file_put_contents("$d/final.pdf", $pdf);
file_put_contents("$d/copyedit-v2.pdf", Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>Copyedited v2</h1>')->output());
file_put_contents("$d/not-a-pdf.pdf", "This is plain text renamed to pdf\n");
$z = new ZipArchive; $z->open("$d/copyedited.docx", ZipArchive::CREATE|ZipArchive::OVERWRITE);
$z->addFromString('[Content_Types].xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
$z->addFromString('_rels/.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
$z->addFromString('word/document.xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Copyedited walk manuscript r1</w:t></w:r></w:p></w:body></w:document>');
$z->close();
