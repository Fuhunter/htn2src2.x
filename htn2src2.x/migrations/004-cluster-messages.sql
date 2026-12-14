-- Sicherheits-Nachbesserung: Cluster-Rundmails (cluster.php?a=clustermsg)
-- wurden früher ungefiltert gespeichert und in mail.php roh ausgegeben
-- (gespeichertes XSS). Die aktuelle Version speichert Betreff und Text
-- kodiert (Text mit <br />-Zeilenumbrüchen). Hier werden alte Rundmails
-- entschärft; bereits kodierte Nachrichten bleiben unverändert.
-- Mehrfach ausführbar.
SET NAMES utf8mb4;
UPDATE mails
   SET subject = REPLACE(REPLACE(REPLACE(REPLACE(subject, '<', '&lt;'), '>', '&gt;'), '"', '&quot;'), '''', '&#039;')
 WHERE user2_name = 'Dein Cluster' AND subject REGEXP '[<>"'']';
UPDATE mails
   SET text = REPLACE(REPLACE(REPLACE(REPLACE(text, '<', '&lt;'), '>', '&gt;'), '"', '&quot;'), '''', '&#039;')
 WHERE user2_name = 'Dein Cluster' AND REPLACE(text, '<br />', '') REGEXP '[<>"'']';
