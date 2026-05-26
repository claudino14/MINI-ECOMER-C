<?php
// ============================================================
//  backend/endpoints/api.php  — único endpoint do projecto
//  URL: /techshop/backend/endpoints/api.php?mod=X&action=Y
// ============================================================
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../helpers/response.php';
require_once __DIR__.'/../helpers/auth.php';
require_once __DIR__.'/../helpers/currency.php';

setCorsHeaders();
startSession();

$mod    = $_GET['mod']    ?? '';
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$body   = $method === 'POST' ? getJsonBody() : [];

// ============================================================
// AUTH
// ============================================================
if ($mod === 'auth') {
    $db = getDB();

    if ($action === 'session') {
        $u = getSessionUser();
        jsonSuccess(['authenticated' => (bool)$u, 'user' => $u]);
    }

    if ($action === 'register' && $method === 'POST') {
        $name  = trim($body['name']  ?? '');
        $email = trim($body['email'] ?? '');
        $pass  = trim($body['password'] ?? '');
        $conf  = trim($body['confirm']  ?? '');
        if (!$name || !$email || !$pass) jsonError('Preencha todos os campos.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Email inválido.');
        if (strlen($pass) < 6) jsonError('Senha mínimo 6 caracteres.');
        if ($pass !== $conf) jsonError('Senhas não coincidem.');
        $exists = $db->prepare("SELECT id FROM users WHERE email=?"); $exists->execute([$email]);
        if ($exists->fetch()) jsonError('Email já registado.');
        $db->prepare("INSERT INTO users (name,email,password_hash) VALUES (?,?,?)")
           ->execute([$name, $email, password_hash($pass, PASSWORD_BCRYPT)]);
        jsonSuccess(['message'=>'Conta criada!'], 201);
    }

    if ($action === 'login' && $method === 'POST') {
        $email = trim($body['email'] ?? '');
        $pass  = trim($body['password'] ?? '');
        if (!$email || !$pass) jsonError('Preencha email e senha.');
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? LIMIT 1"); $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($pass, $user['password_hash'])) jsonError('Email ou senha incorrectos.', 401);
        loginUser($user);
        jsonSuccess(['message'=>'Login realizado!','user'=>['id'=>$user['id'],'name'=>$user['name'],'role'=>$user['role']]]);
    }

    if ($action === 'logout') {
        logoutUser();
        jsonSuccess(['message'=>'Sessão terminada.']);
    }

    if ($action === 'forgot' && $method === 'POST') {
        $email = trim($body['email'] ?? '');
        $stmt  = $db->prepare("SELECT id FROM users WHERE email=?"); $stmt->execute([$email]);
        $user  = $stmt->fetch();
        if ($user) {
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            $db->prepare("UPDATE users SET reset_token=?,reset_expires=? WHERE id=?")->execute([$token,$expires,$user['id']]);
            $link = 'http://localhost/techshop/frontend/pages/reset-password.html?token='.$token;
            jsonSuccess(['message'=>'Link gerado.','reset_link'=>$link]);
        }
        jsonSuccess(['message'=>'Se o email existir, receberá um link.']);
    }

    if ($action === 'reset' && $method === 'POST') {
        $token = trim($body['token'] ?? '');
        $pass  = trim($body['password'] ?? '');
        $conf  = trim($body['confirm']  ?? '');
        if (!$token || !$pass) jsonError('Dados inválidos.');
        if ($pass !== $conf) jsonError('Senhas não coincidem.');
        $stmt = $db->prepare("SELECT id FROM users WHERE reset_token=? AND reset_expires>NOW()"); $stmt->execute([$token]);
        $user = $stmt->fetch();
        if (!$user) jsonError('Token inválido ou expirado.');
        $db->prepare("UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE id=?")
           ->execute([password_hash($pass, PASSWORD_BCRYPT), $user['id']]);
        jsonSuccess(['message'=>'Senha alterada!']);
    }
}

// ============================================================
// PRODUCTS
// ============================================================
if ($mod === 'products') {
    $db   = getDB();
    $lang = $_GET['lang'] ?? 'pt';
    $cat  = $lang === 'fr' ? 'c.name_fr' : 'c.name_pt';

    if ($action === 'list') {
        $catId  = (int)($_GET['category'] ?? 0);
        $search = trim($_GET['search'] ?? '');
        $sql    = "SELECT p.*,{$cat} AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1";
        $params = [];
        if ($catId)  { $sql .= " AND p.category_id=?"; $params[] = $catId; }
        if ($search) { $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
        $sql .= " ORDER BY p.id DESC";
        $stmt = $db->prepare($sql); $stmt->execute($params);
        jsonSuccess($stmt->fetchAll());
    }

    if ($action === 'categories') {
        $col  = $lang === 'fr' ? 'name_fr' : 'name_pt';
        $rows = $db->query("SELECT id,{$col} AS name,slug FROM categories ORDER BY name")->fetchAll();
        jsonSuccess($rows);
    }

    if ($action === 'create' && $method === 'POST') {
        requireAdmin();
        $db->prepare("INSERT INTO products (category_id,name,description,price,stock,image_url) VALUES (?,?,?,?,?,?)")
           ->execute([$body['category_id'],$body['name'],$body['description']??'',$body['price'],$body['stock']??0,$body['image_url']??null]);
        jsonSuccess(['message'=>'Produto criado!'], 201);
    }

    if ($action === 'update' && $method === 'POST') {
        requireAdmin();
        $id = (int)($_GET['id']??0);
        $db->prepare("UPDATE products SET category_id=?,name=?,description=?,price=?,stock=?,image_url=? WHERE id=?")
           ->execute([$body['category_id'],$body['name'],$body['description']??'',$body['price'],$body['stock'],$body['image_url']??null,$id]);
        jsonSuccess(['message'=>'Produto actualizado!']);
    }

    if ($action === 'delete' && $method === 'POST') {
        requireAdmin();
        $id = (int)($_GET['id']??0);
        $db->prepare("UPDATE products SET is_active=0 WHERE id=?")->execute([$id]);
        jsonSuccess(['message'=>'Produto removido!']);
    }
}

// ============================================================
// ORDERS
// ============================================================
if ($mod === 'orders') {
    $db = getDB();

    if ($action === 'checkout' && $method === 'POST') {
        $user = requireAuth();
        $cart = $body['cart'] ?? [];
        if (empty($cart)) jsonError('Carrinho vazio.');
        $items = [];
        foreach ($cart as $entry) {
            $pid = (int)($entry['product_id']??0);
            $qty = (int)($entry['quantity']??1);
            $stmt = $db->prepare("SELECT * FROM products WHERE id=? AND is_active=1"); $stmt->execute([$pid]);
            $p = $stmt->fetch();
            if (!$p) jsonError("Produto #$pid não encontrado.");
            if ($p['stock'] < $qty) jsonError("Stock insuficiente: {$p['name']}");
            $items[] = ['product_id'=>$pid,'quantity'=>$qty,'unit_price'=>(float)$p['price']];
        }
        $total = array_reduce($items, fn($s,$i) => $s + $i['unit_price']*$i['quantity'], 0);
        $db->beginTransaction();
        $db->prepare("INSERT INTO orders (user_id,total) VALUES (?,?)")->execute([$user['id'],$total]);
        $oid = (int)$db->lastInsertId();
        foreach ($items as $i) {
            $db->prepare("INSERT INTO order_items (order_id,product_id,quantity,unit_price) VALUES (?,?,?,?)")
               ->execute([$oid,$i['product_id'],$i['quantity'],$i['unit_price']]);
            $db->prepare("UPDATE products SET stock=stock-? WHERE id=?")->execute([$i['quantity'],$i['product_id']]);
        }
        $db->commit();
        jsonSuccess(['order_id'=>$oid,'message'=>'Encomenda realizada!'], 201);
    }

    if ($action === 'my') {
        $user = requireAuth();
        $rows = $db->prepare("SELECT o.*,COUNT(oi.id) AS item_count FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id WHERE o.user_id=? GROUP BY o.id ORDER BY o.created_at DESC");
        $rows->execute([$user['id']]);
        jsonSuccess($rows->fetchAll());
    }

    if ($action === 'detail') {
        $user = requireAuth();
        $id   = (int)($_GET['id']??0);
        $uid  = $user['role']==='admin' ? 0 : $user['id'];
        $stmt = $db->prepare("SELECT o.*,u.name AS user_name,u.email AS user_email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=? AND (?=0 OR o.user_id=?) LIMIT 1");
        $stmt->execute([$id,$uid,$uid]);
        $order = $stmt->fetch();
        if (!$order) jsonError('Não encontrada.', 404);
        $its = $db->prepare("SELECT oi.*,p.name AS product_name,p.image_url FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?");
        $its->execute([$id]);
        $order['items'] = $its->fetchAll();
        jsonSuccess($order);
    }

    if ($action === 'admin') {
        requireAdmin();
        $rows = $db->query("SELECT o.*,u.name AS user_name,u.email AS user_email,COUNT(oi.id) AS item_count FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN order_items oi ON oi.order_id=o.id GROUP BY o.id ORDER BY o.created_at DESC")->fetchAll();
        jsonSuccess($rows);
    }

    if ($action === 'status' && $method === 'POST') {
        requireAdmin();
        $id = (int)($_GET['id']??0);
        $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$body['status'],$id]);
        jsonSuccess(['message'=>'Estado actualizado!']);
    }

    if ($action === 'stats') {
        requireAdmin();
        $s = $db->query("SELECT COUNT(*) AS total_orders,COALESCE(SUM(total),0) AS total_revenue,COUNT(CASE WHEN status='pending' THEN 1 END) AS pending_orders FROM orders")->fetch();
        $s['total_users']    = $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
        $s['total_products'] = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
        jsonSuccess($s);
    }
}

// ============================================================
// CURRENCY
// ============================================================
if ($mod === 'currency') {
    if ($action === 'convert') {
        $amount = (float)($_GET['amount']??0);
        $to     = strtoupper($_GET['to']??'EUR');
        jsonSuccess(['converted'=>convertCurrency($amount,$to),'currency'=>$to]);
    }
}

// ============================================================
// EXPORT CSV
// ============================================================
if ($mod === 'export' && $action === 'csv') {
    requireAdmin();
    $db   = getDB();
    $rows = $db->query("SELECT o.id,u.name,u.email,o.total,o.status,o.created_at,COUNT(oi.id) AS itens FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN order_items oi ON oi.order_id=o.id GROUP BY o.id ORDER BY o.created_at DESC")->fetchAll();
    $st   = ['pending'=>'Pendente','paid'=>'Pago','shipped'=>'Enviado','delivered'=>'Entregue','cancelled'=>'Cancelado'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="encomendas_'.date('Y-m-d').'.csv"');
    $out = fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out,['ID','Cliente','Email','Total EUR','Estado','Itens','Data'],';');
    foreach ($rows as $r) fputcsv($out,[$r['id'],$r['name'],$r['email'],number_format($r['total'],2,',','.'),$st[$r['status']]??$r['status'],$r['itens'],date('d/m/Y',strtotime($r['created_at']))],';');
    fclose($out); exit;
}

jsonError('Rota não encontrada.', 404);
