<?php
if (!defined('IN_HTN'))
{
    die('Hacking attempt');
}
// News
$error = "";
$ok = "";

if (isset($_POST['submit']) && ($_POST['submit'] ?? '') == "Abschicken")
{
    $titel = trim((string)($_POST['titel'] ?? ''));
    $news = trim((string)($_POST['news'] ?? ''));
    if ($titel == '' || $news == '')
    {
        $error = 'Bitte Titel und News ausfüllen.';
    } else
    {
        // Neue News anlegen; auf der Startseite wird immer die neueste angezeigt
        db_query("INSERT INTO news SET titel='" . db_escape(mb_substr($titel, 0, 60)) . "', news='" . db_escape(mb_substr($news, 0, 250)) . "'");
        $ok = 'News gespeichert!';
    }
}

?>

<div class="content" id="news">
<?php

$get = new get();
$game = new game();

$c = $get->get_news();
if ($c)
    echo $game->infobox(nl2br((string)$c['titel']), 'info', nl2br((string)$c['news']), 'id');
?>
<p><?php echo htmlspecialchars($error . $ok); ?></p>
<h3>Aktuelle News</h3>
<form action="index.php?m=news&amp;sid=<?php echo htmlspecialchars($sid); ?>" method="post">
<table>
<tr><th>Titel:</th><td><input name="titel" size="15" maxlength="60" /></td></tr>
<tr><th>News:</th><td><textarea name="news" rows="4" cols="30"></textarea></td></tr>
<tr><th>Aktionen:</th><td><input type="submit" name="submit" value="Abschicken" />
</td></tr>
</table>
</form>
</div>
