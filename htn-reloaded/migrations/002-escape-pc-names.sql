-- PC-Namen wurden früher ungefiltert gespeichert (Stored XSS). Neue Namen werden
-- mit safeentities() gespeichert; diese Migration maskiert bereits vorhandene Namen.
-- Bereits maskierte Namen (&lt; usw.) bleiben unverändert, weil '&' nicht ersetzt wird.
UPDATE pcs SET name = REPLACE(REPLACE(REPLACE(REPLACE(name, '<', '&lt;'), '>', '&gt;'), '"', '&quot;'), '''', '&#039;')
 WHERE name REGEXP '[<>"'']';
