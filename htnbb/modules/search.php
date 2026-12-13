<?php

/**
 * search.php 
 * @author      Ingmar
 * @copyright   HackTheNet-Team (www.hackthenet.org)
 * @version     0.0.0.1
 **/

if(!defined('IN_BB')) die('Hacking attempt!');

/**
 * user module data
 **/
class htnbb_module_search extends i_htnbb_module
{
  
  public function __construct()
  {
    $this->m_id = 'search';
  }
  
  public function &set_page($pageid)
  {
    switch($pageid)
    {
    case 'search':          $this->current_page = new htn_module_page($this, $pageid, 'Suche'); break;
    default: $this->current_page = false;
    }
    return $this->current_page;
  }
  
  /**
   * 
   **/
  public function search()
  {
    global $user_logged_in, $error_occured, $error_msg, $ignore_errors, $usr;
    
    $exec = (getifset($_GET, 'exec') == 1);
    $results = array();
    
    if($exec)
    {
      $query = trim((string)($_POST['query'] ?? ''));
      
      // dumme Zeichen rausschmeißen, in Wörter zerlegen
      $words = preg_split('/\s+/u', (string)preg_replace('/[^a-zA-Z0-9_äüößÄÖÜ ]/iu', ' ', $query), -1, PREG_SPLIT_NO_EMPTY);
      $words = array_slice($words, 0, 10);
      
      // für BOOLEAN MODE vorbereiten, +se vorranstellen
      $query = (count($words) > 0 ? ' +' . implode(' +', $words) : '');
      $pquery = prepare_string_for_query($query);
      
      // und los geht's:
      $r = ($query === '' ? false : db_query('SELECT topic_id, id AS post_id, subject, text, time, (SELECT subject FROM posts p2 WHERE p2.id=(SELECT first_post_id FROM topics t2 WHERE t2.id=p.topic_id)) AS topic_subject, '.
        'MATCH (subject, text) AGAINST(\'' . $pquery . '\' IN BOOLEAN MODE) AS `rank` FROM posts p WHERE MATCH (subject, text) '.
        'AGAINST(\'' . $pquery . '\' IN BOOLEAN MODE) AND ' . search_readable_topics_sql($usr) . ' ORDER BY `rank` DESC, topic_id ASC, post_id ASC LIMIT 200'));
      
      $results = array();
      
      while($r && $entry = $r->fetch_assoc())
      {
        // Seiten, in denen ein oder mehrer Suchwörter vorkommen, durchgehen
        
        $words = array_filter(explode(' +', trim($query, ' +')), 'strlen');
        $matches = array(array(), array());
        if(count($words) > 0)
        {
          preg_match_all('/.{0,25}(' . implode('|', array_map(function($w) { return preg_quote($w, '/'); }, $words)) . ').{0,25}/isu', $entry['text'], $matches);
        }
        
        $entry['text'] = '';
        foreach($matches[0] as $index => $match)
        {
          // Die Suchwörter aus dem Text schnippeln und highlighten:
          $searchword = htmlspecialchars($matches[1][$index]);
          $match = htmlspecialchars($match);
          $entry['text'] .= '... ' . str_replace($searchword, '<span class="searchword">' . $searchword . '</span>', $match) . ' ... ';
        }
        if(empty($entry['subject'])) $entry['subject'] = 'Post #' . $entry['post_id'];
        $entry['subject'] = htmlspecialchars($entry['subject']);
        
        $results[$entry['topic_id']][] = $entry;
        $results[$entry['topic_id']]['subject'] = htmlspecialchars((string)$entry['topic_subject']);
      }
      
      #print_r($results);
      
    }
    
    include(SHOW_TEMPLATE_FILE);
  }
  
}



/**
 * SQL-Bedingung: nur Beiträge aus Foren, die der Benutzer lesen darf
 * (sonst würde die Suche Texte aus internen Foren verraten).
 **/
function search_readable_topics_sql($usr)
{
  $uid = ($usr instanceof user ? (int)$usr->id : 0);
  $gid_sql = ($uid != 0 ? 'IN (SELECT group_id FROM user_groups WHERE user_id = ' . $uid . ')' : '= ' . (int)GUEST_GROUP);
  return 'p.topic_id IN (SELECT t.id FROM topics t WHERE t.forum_id IN (SELECT gp.forum_id FROM group_permissions gp WHERE gp.group_id ' .
    $gid_sql . ' AND gp.action = \'' . prepare_string_for_query(A_READ_TOPICS) . '\'))';
}

