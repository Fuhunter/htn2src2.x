-- Sicherheits-Nachbesserung: PC-Namen wurden früher ungefiltert gespeichert
-- und an vielen Stellen ausgegeben (gespeichertes XSS). Bestehende Namen
-- werden hier entschärft; neue Namen speichert das Spiel bereits kodiert.
SET NAMES utf8mb4;
UPDATE pcs SET name = REPLACE(REPLACE(REPLACE(REPLACE(name, '<', '&lt;'), '>', '&gt;'), '"', '&quot;'), '''', '&#039;')
 WHERE name REGEXP '[<>"'']';
