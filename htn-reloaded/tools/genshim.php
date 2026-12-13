<?php
// Generates include/compat.php: global functions forwarding to the helper classes.
// Usage (from htn-reloaded/): php tools/genshim.php . > include/compat.php
define('IN_HTN',1); define('site_path', $argv[1].'/'); define('DIRSEP','/');
$classes = ['dbc','gres','get','ingame','layout','game','mail','cluster','cboard','abook','pub','points'];
$skip = [];  // names never to shim
foreach ($classes as $c) require_once $argv[1].'/include/'.$c.'.php';
$fns = []; $out = [];
$emit = function($fname, $class, $method) use (&$fns, &$out) {
  $lf = strtolower($fname);
  if (isset($fns[$lf]) || function_exists($lf)) { fwrite(STDERR, "skip $fname ($class::$method)\n"); return; }
  $m = new ReflectionMethod($class, $method);
  $params = []; $args = [];
  foreach ($m->getParameters() as $p) {
    $s = ($p->isPassedByReference() ? '&' : '') . '$' . $p->getName();
    if ($p->isDefaultValueAvailable()) $s .= ' = ' . var_export($p->getDefaultValue(), true);
    $params[] = $s; $args[] = '$' . $p->getName();
  }
  $fns[$lf] = 1;
  $out[] = "if (!function_exists('$fname')) {\nfunction $fname(" . implode(', ', $params) . ")\n{\n  return htn_obj('$class')->$method(" . implode(', ', $args) . ");\n}\n}\n";
};
foreach ($classes as $c) {
  foreach ((new ReflectionClass($c))->getMethods() as $m) {
    if ($m->getDeclaringClass()->getName() !== $c || $m->isConstructor()) continue;
    $emit($m->getName(), $c, $m->getName());
  }
}
// alte Namen aus HTN 2.0: getuser() -> get::get_User() usw.
foreach ((new ReflectionClass('get'))->getMethods() as $m) {
  $n = $m->getName();
  if (stripos($n, 'get_') === 0) $emit('get' . substr($n, 4), 'get', $n);
}
$emit('file_get', 'get', 'get_file');
$emit('file_put', 'get', 'put_file');
echo "<?php\n/*\n * compat.php - automatisch erzeugt (siehe README)\n *\n * HTN-Reloaded hat die Funktionen aus HTN 2.0/2.1 in Klassen verschoben\n * (include/*.php), viele Seiten rufen sie aber noch als globale Funktionen\n * auf (z.B. db_query(), getuser(), createlayout_top()). Diese Datei stellt\n * für jede Methode eine gleichnamige globale Funktion bereit. Funktionen,\n * die schon existieren (z.B. aus admin/layout.php), werden übersprungen.\n *\n * Neu erzeugen: siehe README (tools/genshim.php)\n */\n\nif (!defined('IN_HTN')) {\n  die('Hacking attempt');\n}\n\n/** Gemeinsame Instanz einer Hilfsklasse. */\nif (!function_exists('htn_obj')) {\nfunction htn_obj(\$class)\n{\n  static \$objs = array();\n  if (!isset(\$objs[\$class])) \$objs[\$class] = new \$class();\n  return \$objs[\$class];\n}\n}\n\n";
echo implode("\n", $out);
