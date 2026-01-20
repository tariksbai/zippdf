<?php
/**
 * ZipPDF - Connexion à la base de données
 *
 * @version 1.0.0
 * @date 2026-01-20
 */

// ================================================
// CONNEXION PDO À LA BASE DE DONNÉES
// ================================================

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (PDOException $e) {
    // En développement, afficher l'erreur
    if (ENVIRONMENT === 'dev') {
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    } else {
        // En production, logger l'erreur et afficher un message générique
        error_log("Database connection error: " . $e->getMessage());
        die("Une erreur s'est produite. Veuillez réessayer plus tard.");
    }
}

// ================================================
// FONCTIONS DE BASE DE DONNÉES
// ================================================

/**
 * Exécuter une requête SELECT et retourner tous les résultats
 */
function db_query($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        write_log("Database query error: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Exécuter une requête SELECT et retourner un seul résultat
 */
function db_query_one($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    } catch (PDOException $e) {
        write_log("Database query error: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Exécuter une requête INSERT/UPDATE/DELETE
 */
function db_execute($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        write_log("Database execute error: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Obtenir le dernier ID inséré
 */
function db_last_insert_id() {
    global $pdo;
    return $pdo->lastInsertId();
}

/**
 * Commencer une transaction
 */
function db_begin_transaction() {
    global $pdo;
    return $pdo->beginTransaction();
}

/**
 * Valider une transaction
 */
function db_commit() {
    global $pdo;
    return $pdo->commit();
}

/**
 * Annuler une transaction
 */
function db_rollback() {
    global $pdo;
    return $pdo->rollBack();
}

/**
 * Compter le nombre de lignes
 */
function db_count($table, $where = '', $params = []) {
    global $pdo;
    try {
        $sql = "SELECT COUNT(*) as count FROM $table";
        if ($where) {
            $sql .= " WHERE $where";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['count'];
    } catch (PDOException $e) {
        write_log("Database count error: " . $e->getMessage(), 'ERROR');
        return 0;
    }
}

/**
 * Vérifier si un enregistrement existe
 */
function db_exists($table, $where, $params = []) {
    return db_count($table, $where, $params) > 0;
}
