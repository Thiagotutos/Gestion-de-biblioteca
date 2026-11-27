<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (!in_array($_SESSION['user_role'] ?? '', ['Administrador', 'Bibliotecario'])) {
    header('Location: dashboard.php');
    exit;
}

// -------------------------------------------------------------
// 1. Verificación suave de columnas en transactions
// -------------------------------------------------------------
try {
    $pdo->query("SELECT responsable, book_titulo, book_isbn, dias_prestamo FROM transactions LIMIT 1");
} catch (Exception $e) {
    try {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN responsable VARCHAR(255) NULL AFTER curso");
    } catch (Exception $e2) {}
    try {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN book_titulo VARCHAR(255) NULL AFTER book_id");
        $pdo->exec("ALTER TABLE transactions ADD COLUMN book_isbn VARCHAR(50) NULL AFTER book_titulo");
        $pdo->exec("ALTER TABLE transactions ADD COLUMN dias_prestamo INT DEFAULT 7 AFTER fecha_devolucion_esperada");
        $pdo->exec("ALTER TABLE transactions MODIFY COLUMN accion VARCHAR(50) NOT NULL");
        $pdo->exec("ALTER TABLE transactions MODIFY COLUMN book_id INT NULL");
    } catch (Exception $e3) {}
}

// -------------------------------------------------------------
// 2. Procesar Préstamo con Duración Editable y Validación de Préstamo Activo
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_book'])) {
    $lector_nombre = trim($_POST['lector_nombre'] ?? '');
    $lector_documento = trim($_POST['lector_documento'] ?? '');
    $turno = $_POST['turno'] ?? null;
    $curso = trim($_POST['curso'] ?? '');
    $responsable = trim($_POST['responsable'] ?? '');
    $librarian_id = $_SESSION['user_id'];
    $librarian_nombre = $_SESSION['user_name'] ?? 'Personal';
    
    // Plazo de préstamo en días (editable, por defecto 7 días / 1 semana)
    $dias_prestamo = isset($_POST['dias_prestamo']) ? max(1, min(90, (int)$_POST['dias_prestamo'])) : 7;
    $fecha_devolucion_esperada = date('Y-m-d', strtotime("+{$dias_prestamo} days"));
    
    // Regla de negocio: Verificar si el lector ya tiene un préstamo activo sin devolver
    if ($lector_nombre !== '') {
        $stmt_check_lector = $pdo->prepare("
            SELECT t.id, COALESCE(b.titulo, t.book_titulo) as titulo, t.fecha_hora, t.fecha_devolucion_esperada, t.lector_nombre
            FROM transactions t
            LEFT JOIN books b ON t.book_id = b.id
            WHERE (
                (:doc != '' AND t.lector_documento = :doc) 
                OR (LOWER(TRIM(t.lector_nombre)) = LOWER(TRIM(:nom)))
            )
            AND t.accion = 'Prestamo'
            AND t.fecha_devolucion_real IS NULL
            AND (b.estado = 'Prestado' OR b.estado IS NULL)
            LIMIT 1
        ");
        $stmt_check_lector->execute([
            ':doc' => $lector_documento,
            ':nom' => $lector_nombre
        ]);
        $prestamo_activo = $stmt_check_lector->fetch(PDO::FETCH_ASSOC);

        if ($prestamo_activo) {
            $tit_libro = !empty($prestamo_activo['titulo']) ? "'{$prestamo_activo['titulo']}'" : "un ejemplar";
            $_SESSION['error_msg'] = "El lector '{$lector_nombre}' ya posee un préstamo activo pendiente de devolución ({$tit_libro}). Debe devolver dicho ejemplar antes de retirar otro libro.";
            header('Location: issue_books.php');
            exit;
        }
    }

    // Recolectar libros solicitados
    $libros_pedidos = [];
    if (!empty($_POST['selected_books']) && is_array($_POST['selected_books'])) {
        foreach ($_POST['selected_books'] as $b_id => $data) {
            $b_id = (int)$b_id;
            $cant = max(1, (int)($data['cantidad'] ?? 1));
            if ($b_id > 0) {
                $libros_pedidos[] = ['id' => $b_id, 'cantidad' => $cant];
            }
        }
    } elseif (!empty($_POST['book_id'])) {
        $single_id = (int)$_POST['book_id'];
        $single_cant = max(1, (int)($_POST['cantidad'] ?? 1));
        if ($single_id > 0) {
            $libros_pedidos[] = ['id' => $single_id, 'cantidad' => $single_cant];
        }
    }

    $total_libros = 0;
    foreach ($libros_pedidos as $lp) {
        $total_libros += $lp['cantidad'];
    }

    if (empty($libros_pedidos)) {
        $_SESSION['error_msg'] = "Debes seleccionar al menos un libro disponible para prestar.";
        header('Location: issue_books.php');
        exit;
    }

    // Regla de negocio: si lleva más de 1 libro/copia, es obligatorio el responsable
    if ($total_libros > 1 && empty($responsable)) {
        $_SESSION['error_msg'] = "Para préstamos de más de 1 libro o copia, es obligatorio especificar el Docente o Adulto Responsable.";
        header('Location: issue_books.php');
        exit;
    }

    if ($lector_nombre !== '') {
        $pdo->beginTransaction();
        try {
            $prestados_count = 0;

            foreach ($libros_pedidos as $item) {
                $base_id = $item['id'];
                $cant_solicitada = $item['cantidad'];

                // Validar libro base
                $stmt_base = $pdo->prepare("SELECT id, titulo, estado FROM books WHERE id = ? FOR UPDATE");
                $stmt_base->execute([$base_id]);
                $libro_base = $stmt_base->fetch();
                if (!$libro_base) {
                    throw new Exception("El libro seleccionado con ID #{$base_id} no existe.");
                }
                if ($libro_base['estado'] !== 'Disponible') {
                    throw new Exception("El ejemplar '{$libro_base['titulo']}' ya no se encuentra disponible.");
                }

                $ids_a_prestar = [$base_id];

                // Si pidió más de 1 copia del mismo título, buscar ejemplares hermanos disponibles
                if ($cant_solicitada > 1) {
                    $stmt_extra = $pdo->prepare("
                        SELECT id FROM books 
                        WHERE titulo = ? AND estado = 'Disponible' AND id != ? 
                        LIMIT ? FOR UPDATE
                    ");
                    $stmt_extra->execute([$libro_base['titulo'], $base_id, $cant_solicitada - 1]);
                    $extras = $stmt_extra->fetchAll(PDO::FETCH_COLUMN);

                    if (count($extras) < ($cant_solicitada - 1)) {
                        $disp = count($extras) + 1;
                        throw new Exception("No hay suficientes copias disponibles de '{$libro_base['titulo']}'. Solicitadas: {$cant_solicitada}, Disponibles: {$disp}.");
                    }

                    foreach ($extras as $extra_id) {
                        $ids_a_prestar[] = (int)$extra_id;
                    }
                }

                // Registrar transacción y actualizar estado a Prestado para cada copia
                foreach ($ids_a_prestar as $bid) {
                    $stmt_info = $pdo->prepare("SELECT titulo, isbn FROM books WHERE id = ?");
                    $stmt_info->execute([$bid]);
                    $bk_row = $stmt_info->fetch(PDO::FETCH_ASSOC);
                    $bk_titulo = $bk_row['titulo'] ?? $libro_base['titulo'];
                    $bk_isbn = $bk_row['isbn'] ?? null;

                    $stmt_trans = $pdo->prepare("
                        INSERT INTO transactions (book_id, book_titulo, book_isbn, user_id, lector_nombre, lector_documento, turno, curso, responsable, librarian_id, librarian_nombre, accion, fecha_devolucion_esperada, dias_prestamo) 
                        VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, 'Prestamo', ?, ?)
                    ");
                    $stmt_trans->execute([
                        $bid, 
                        $bk_titulo,
                        $bk_isbn,
                        $lector_nombre, 
                        $lector_documento, 
                        $turno, 
                        $curso, 
                        $responsable ?: null, 
                        $librarian_id,
                        $librarian_nombre,
                        $fecha_devolucion_esperada,
                        $dias_prestamo
                    ]);

                    $stmt_bk_upd = $pdo->prepare("UPDATE books SET estado = 'Prestado' WHERE id = ?");
                    $stmt_bk_upd->execute([$bid]);

                    $prestados_count++;
                }
            }

            $pdo->commit();

            $info_resp = !empty($responsable) ? " (Responsable: {$responsable})" : "";
            $txt_dias = ($dias_prestamo === 1) ? "1 día" : (($dias_prestamo === 7) ? "1 semana (7 días)" : "{$dias_prestamo} días");
            $_SESSION['success_msg'] = "Préstamo registrado exitosamente: {$prestados_count} ejemplar(es) a {$lector_nombre}{$info_resp}. Plazo: {$txt_dias} (Fecha límite: " . date('d/m/Y', strtotime($fecha_devolucion_esperada)) . ").";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['error_msg'] = "Error al procesar el préstamo: " . $e->getMessage();
        }
        header('Location: issue_books.php');
        exit;
    }
}

// -------------------------------------------------------------
// 2. Procesar Renovación (Extiende el Límite por el Plazo Indicado o el Original)
// -------------------------------------------------------------
if (isset($_GET['renew_book'])) {
    $book_id = (int)$_GET['renew_book'];
    
    $pdo->beginTransaction();
    try {
        // Verificar que el libro esté efectivamente prestado
        $stmt_bk = $pdo->prepare("SELECT titulo, estado FROM books WHERE id = ? FOR UPDATE");
        $stmt_bk->execute([$book_id]);
        $bk = $stmt_bk->fetch();
        if (!$bk || $bk['estado'] !== 'Prestado') {
            throw new Exception("Solo se pueden renovar libros que se encuentren actualmente prestados.");
        }

        // Obtener el préstamo activo actual
        $stmt_user = $pdo->prepare("
            SELECT id, fecha_devolucion_esperada, lector_nombre, dias_prestamo 
            FROM transactions 
            WHERE book_id = ? AND accion = 'Prestamo' 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt_user->execute([$book_id]);
        $last_trans = $stmt_user->fetch(PDO::FETCH_ASSOC);
        
        if ($last_trans) {
            // Días a renovar: toma parámetro GET 'days' si existe, o el valor original del préstamo, o 7 por defecto
            $dias_renovar = isset($_GET['days']) ? max(1, min(90, (int)$_GET['days'])) : max(1, (int)($last_trans['dias_prestamo'] ?? 7));
            
            // Calcular nueva fecha: $dias_renovar a partir de hoy (o de la fecha límite actual si aún está vigente)
            $hoy = date('Y-m-d');
            $fecha_base = (!empty($last_trans['fecha_devolucion_esperada']) && $last_trans['fecha_devolucion_esperada'] > $hoy)
                ? strtotime($last_trans['fecha_devolucion_esperada'])
                : time();
            
            $nueva_fecha_esperada = date('Y-m-d', strtotime("+{$dias_renovar} days", $fecha_base));
            
            $stmt_renew = $pdo->prepare("UPDATE transactions SET fecha_devolucion_esperada = ?, dias_prestamo = ? WHERE id = ?");
            $stmt_renew->execute([$nueva_fecha_esperada, $dias_renovar, $last_trans['id']]);
            
            $pdo->commit();
            $txt_dias_renov = ($dias_renovar === 1) ? "1 día adicional" : (($dias_renovar === 7) ? "1 semana adicional" : "{$dias_renovar} días adicionales");
            $_SESSION['success_msg'] = "Préstamo renovado con éxito por {$txt_dias_renov} para {$last_trans['lector_nombre']}. Nueva fecha límite: " . date('d/m/Y', strtotime($nueva_fecha_esperada)) . ".";
        } else {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['error_msg'] = "No se encontró un préstamo activo para renovar.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_msg'] = "Error al renovar el préstamo: " . $e->getMessage();
    }
    header('Location: issue_books.php');
    exit;
}

// -------------------------------------------------------------
// 3. Procesar Devolución
// -------------------------------------------------------------
if (isset($_GET['return_book'])) {
    $book_id = (int)$_GET['return_book'];
    $librarian_id = $_SESSION['user_id'];
    $librarian_nombre = $_SESSION['user_name'] ?? 'Personal';
    
    $pdo->beginTransaction();
    try {
        // Verificar que el libro exista y esté efectivamente prestado
        $stmt_bk = $pdo->prepare("SELECT titulo, estado FROM books WHERE id = ? FOR UPDATE");
        $stmt_bk->execute([$book_id]);
        $bk = $stmt_bk->fetch();
        if (!$bk || $bk['estado'] !== 'Prestado') {
            throw new Exception("El libro ya se encuentra disponible o no está registrado como prestado.");
        }

        // Encontrar quién tenía el libro y recuperar turno, curso, responsable, etc.
        $stmt_user = $pdo->prepare("SELECT id, user_id, lector_nombre, lector_documento, turno, curso, responsable, book_isbn FROM transactions WHERE book_id = ? AND accion = 'Prestamo' ORDER BY id DESC LIMIT 1");
        $stmt_user->execute([$book_id]);
        $last_trans = $stmt_user->fetch(PDO::FETCH_ASSOC);
        
        // Registrar devolución con fecha_devolucion_real
        $stmt = $pdo->prepare("
            INSERT INTO transactions (book_id, book_titulo, book_isbn, user_id, lector_nombre, lector_documento, turno, curso, responsable, librarian_id, librarian_nombre, accion, fecha_devolucion_real) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Devolucion', NOW())
        ");
        $stmt->execute([
            $book_id, 
            $bk['titulo'] ?? null,
            $last_trans['book_isbn'] ?? null,
            $last_trans['user_id'] ?? null, 
            $last_trans['lector_nombre'] ?? null, 
            $last_trans['lector_documento'] ?? null, 
            $last_trans['turno'] ?? null, 
            $last_trans['curso'] ?? null, 
            $last_trans['responsable'] ?? null,
            $librarian_id,
            $librarian_nombre
        ]);
        
        // Actualizar fecha_devolucion_real en el registro de préstamo original
        if (!empty($last_trans['id'])) {
            $stmt_update_orig = $pdo->prepare("UPDATE transactions SET fecha_devolucion_real = NOW() WHERE id = ?");
            $stmt_update_orig->execute([$last_trans['id']]);
        }

        // Actualizar estado del libro a Disponible
        $stmt2 = $pdo->prepare("UPDATE books SET estado = 'Disponible' WHERE id = ?");
        $stmt2->execute([$book_id]);
        
        $pdo->commit();
        $_SESSION['success_msg'] = "Libro devuelto exitosamente.";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_msg'] = "Error al devolver el libro: " . $e->getMessage();
    }
    header('Location: issue_books.php');
    exit;
}

// Obtener datos para los select
$readers = $pdo->query("SELECT id, nombre, email FROM users ORDER BY nombre ASC")->fetchAll();

// Obtener historial de préstamos activos (con Número de inventario, fecha, límite de devolución, etc.)
$query = "
    SELECT t.id, b.titulo, b.isbn, b.id as book_id, 
           a.name as autor,
           COALESCE(t.lector_nombre, u.nombre) as lector, 
           t.lector_documento, t.turno, t.curso, t.responsable, t.fecha_hora,
           t.fecha_devolucion_esperada, t.dias_prestamo
    FROM transactions t
    JOIN books b ON t.book_id = b.id
    LEFT JOIN authors a ON b.author_id = a.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.id IN (
        SELECT MAX(id) FROM transactions WHERE accion = 'Prestamo' GROUP BY book_id
    ) AND t.accion = 'Prestamo' AND b.estado = 'Prestado'
    ORDER BY t.fecha_hora DESC
";
$prestamos = $pdo->query($query)->fetchAll();

// Obtener historial completo de logs / transacciones (hasta 500 registros más recientes)
$query_logs = "
    SELECT t.id, t.accion, t.fecha_hora, t.fecha_devolucion_esperada, t.fecha_devolucion_real, t.dias_prestamo,
           COALESCE(t.lector_nombre, u.nombre, 'No especificado') as lector,
           t.lector_documento, t.turno, t.curso, t.responsable,
           COALESCE(b.id, t.book_id) as book_id,
           COALESCE(b.titulo, t.book_titulo, '[Libro no disponible]') as titulo,
           COALESCE(b.isbn, t.book_isbn, 'S/N') as isbn,
           a.name as autor,
           COALESCE(lib.nombre, t.librarian_nombre, 'Personal anterior') as bibliotecario
    FROM transactions t
    LEFT JOIN books b ON t.book_id = b.id
    LEFT JOIN authors a ON b.author_id = a.id
    LEFT JOIN users u ON t.user_id = u.id
    LEFT JOIN users lib ON t.librarian_id = lib.id
    ORDER BY t.fecha_hora DESC, t.id DESC
    LIMIT 500
";
$logs_movimientos = $pdo->query($query_logs)->fetchAll();
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<div class="content-header">
    <h2>Préstamos Biblioteca</h2>
</div>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_msg']); unset($_SESSION['success_msg']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-warning"><?php echo htmlspecialchars($_SESSION['error_msg']); unset($_SESSION['error_msg']); ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
    <div class="alert alert-warning"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="split-layout">
    <!-- Formulario Prestar -->
    <div class="form-container form-pane">
        <h3>Registrar Préstamo</h3>
        <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: middle;">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            Plazo de préstamo configurable (por defecto 1 semana / 7 días, o 1, 2 días, etc.).
        </p>

        <form method="POST" id="formIssueBook">
            <!-- Buscador predictivo de libros -->
            <div class="form-group" style="position: relative; margin-bottom: 12px;">
                <label><strong>Buscar y Agregar Libro (Título, Autor, Materia, Signatura o Nº Inv.) *</strong></label>
                <input type="text" id="bookSearchInput" class="form-control" placeholder="Buscar por título, autor, materia, signatura, ISBN o Nº de inventario..." autocomplete="off">
                <div id="bookSearchResults" style="display:none; position:absolute; top:100%; left:0; right:0; background:white; border:1px solid #ccc; max-height:260px; overflow-y:auto; z-index:100; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-radius: 4px;"></div>
            </div>

            <!-- Lista interactiva de libros seleccionados -->
            <div id="selectedBooksContainer" style="margin-bottom: 18px;">
                <div id="selectedBooksList" style="display: flex; flex-direction: column; gap: 8px; max-height: 250px; overflow-y: auto;">
                    <div id="noBooksSelectedNotice" style="padding: 12px 14px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; color: #64748b; font-size: 0.88rem;">
                        Busca y selecciona uno o más libros arriba para agregarlos a este préstamo.
                    </div>
                </div>
            </div>

            <div class="form-grid-fields">
                <div class="form-group">
                    <label>Alumno/a (Lector) *</label>
                    <input type="text" name="lector_nombre" class="form-control" required placeholder="Ej: Juan Pérez">
                </div>
                <div class="form-group">
                    <label>Turno *</label>
                    <select name="turno" class="form-control" required>
                        <option value="">-- Seleccionar Turno --</option>
                        <option value="Mañana">Mañana</option>
                        <option value="Tarde">Tarde</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Curso *</label>
                    <input type="text" name="curso" class="form-control" required placeholder="Ej: 3ro A, 1º 2da...">
                </div>
                <div class="form-group">
                    <label>Documento / DNI (Opcional)</label>
                    <input type="text" name="lector_documento" class="form-control" placeholder="Ej: 40123456">
                </div>

                <!-- Campo dinámico Responsable: Aparece automáticamente si lleva más de 1 libro/copia -->
                <div class="form-group" id="divResponsable" style="display: none; background: #fff8e1; border: 1px solid #ffe082; padding: 10px 14px; border-radius: 6px;">
                    <label style="color: #b78103; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                        Docente / Adulto Responsable *
                    </label>
                    <input type="text" name="responsable" id="inputResponsable" class="form-control" placeholder="Ej: Prof. Mariana Fernández">
                    <small style="color: #795548; font-size: 0.8rem; display: block; margin-top: 4px;">
                        Obligatorio porque se retiran <strong><span id="txtCantLibros">2</span> libros/copias</strong>.
                    </small>
                </div>
            </div>

            <!-- Selector de Plazo de Préstamo (Editable) -->
            <div class="form-group" style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 14px; border-radius: 6px; margin-top: 12px;">
                <label style="font-weight: 600; color: #1e293b; display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                    <span>Plazo de Préstamo (Días) *</span>
                    <span id="labelDiasTexto" style="font-size: 0.85rem; color: #0288d1; font-weight: 600;">7 días (1 semana)</span>
                </label>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="number" id="inputDiasPrestamo" name="dias_prestamo" min="1" max="90" value="7" class="form-control" style="max-width: 90px; font-weight: bold; text-align: center;" required oninput="updateDiasLabel(this.value)">
                    <span style="font-size: 0.85rem; color: #64748b;">días corridos</span>
                </div>
                <div style="display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap;">
                    <button type="button" class="btn-dias-preset" style="padding: 3px 8px; font-size: 0.78rem; background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setDiasPrestamo(1, this)">1 día</button>
                    <button type="button" class="btn-dias-preset" style="padding: 3px 8px; font-size: 0.78rem; background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setDiasPrestamo(2, this)">2 días</button>
                    <button type="button" class="btn-dias-preset active-preset" style="padding: 3px 8px; font-size: 0.78rem; background: #0288d1; color: white; border: 1px solid #0288d1; border-radius: 4px; cursor: pointer; font-weight: 600;" onclick="setDiasPrestamo(7, this)">7 días (1 sem)</button>
                    <button type="button" class="btn-dias-preset" style="padding: 3px 8px; font-size: 0.78rem; background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setDiasPrestamo(14, this)">14 días</button>
                </div>
            </div>

            <div style="margin-top: 15px;">
                <button type="submit" name="issue_book" id="btnSubmitLoan" class="btn btn-primary" style="padding: 10px 24px;">
                    Registrar Préstamo (<span id="btnTxtCant">0 libros</span> - <span id="btnTxtDias">7 días</span>)
                </button>
            </div>
        </form>
    </div>

    <!-- Contenedor de Datos: Pestañas de Préstamos Activos y Logs -->
    <div class="data-pane">
        <!-- Barra de Pestañas -->
        <div class="tabs-bar">
            <button type="button" class="tab-btn active" id="tabActivosBtn" onclick="switchLoanTab('activos')">
                Préstamos Activos (<?php echo count($prestamos); ?>)
            </button>
            <button type="button" class="tab-btn" id="tabLogsBtn" onclick="switchLoanTab('logs')">
                Logs / Historial de Movimientos (<?php echo count($logs_movimientos); ?>)
            </button>
        </div>

        <!-- Pestaña 1: Préstamos Activos -->
        <div id="paneActivos">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h3 style="margin: 0;">Libros Actualmente Prestados (<?php echo count($prestamos); ?>)</h3>
                    <small style="color: #666;">Renovable por el plazo convenido o personalizado</small>
                </div>
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <div style="display: inline-flex; background: #e2e8f0; border-radius: 6px; padding: 2px;">
                        <button type="button" class="btn" style="padding: 4px 10px; font-size: 0.8rem; background: #0288d1; color: white; border: none; border-radius: 4px;" onclick="filterTurnoTable('todos', this)">Todos</button>
                        <button type="button" class="btn" style="padding: 4px 10px; font-size: 0.8rem; background: transparent; color: #475569; border: none; border-radius: 4px;" onclick="filterTurnoTable('Mañana', this)">Mañana</button>
                        <button type="button" class="btn" style="padding: 4px 10px; font-size: 0.8rem; background: transparent; color: #475569; border: none; border-radius: 4px;" onclick="filterTurnoTable('Tarde', this)">Tarde</button>
                    </div>
                    <button type="button" onclick="window.print();" class="btn" style="padding: 5px 12px; font-size: 0.82rem; background: #475569; color: white; border: none;" title="Imprimir planilla de préstamos">
                        Imprimir Planilla
                    </button>
                </div>
            </div>
            <div class="table-responsive table-scroll-5">
            <table class="data-table" id="tablaPrestamosActivos">
                <thead>
                    <tr>
                        <th>Nº Inv.</th>
                        <th>Prestado</th>
                        <th>Título</th>
                        <th>Alumno/a</th>
                        <th>Curso / Turno</th>
                        <th>Vencimiento / Límite</th>
                        <th style="text-align: center; min-width: 190px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prestamos as $p): ?>
                    <?php 
                        $dias_prestamo_item = max(1, (int)($p['dias_prestamo'] ?? 7));
                        $fecha_prestamo = !empty($p['fecha_hora']) ? $p['fecha_hora'] : date('Y-m-d');
                        $fecha_limite = !empty($p['fecha_devolucion_esperada']) 
                            ? $p['fecha_devolucion_esperada'] 
                            : date('Y-m-d', strtotime("+{$dias_prestamo_item} days", strtotime($fecha_prestamo)));
                        
                        $hoy_ts = strtotime(date('Y-m-d'));
                        $limite_ts = strtotime($fecha_limite);
                        $dias_restantes = (int) round(($limite_ts - $hoy_ts) / 86400);
                        $turno_val = trim($p['turno'] ?? '');
                    ?>
                    <tr class="row-prestamo" data-turno="<?php echo htmlspecialchars($turno_val); ?>">
                        <td><strong><?php echo htmlspecialchars($p['isbn'] ?? 'S/N'); ?></strong></td>
                        <td style="white-space: nowrap; font-size: 0.82rem; color: #555;">
                            <?php echo date('d/m/Y', strtotime($p['fecha_hora'])); ?><br>
                            <small style="color: #888;"><?php echo date('H:i', strtotime($p['fecha_hora'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($p['titulo']); ?></strong>
                            <?php if (!empty($p['autor'])): ?>
                                <small style="display:block; color:#666;"><?php echo htmlspecialchars($p['autor']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($p['lector']); ?></strong>
                            <?php if (!empty($p['lector_documento'])): ?>
                                <small style="display:block; font-size: 0.75rem; color:#777;">DNI: <?php echo htmlspecialchars($p['lector_documento']); ?></small>
                            <?php endif; ?>
                            <?php if (!empty($p['responsable'])): ?>
                                <small style="display:inline-block; font-size: 0.76rem; color:#0288d1; background:#e0f2fe; padding:1px 6px; border-radius:3px; margin-top:3px;">
                                    <strong>Resp:</strong> <?php echo htmlspecialchars($p['responsable']); ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span><?php echo htmlspecialchars($p['curso'] ?? '-'); ?></span><br>
                            <span class="status-badge" style="background: #0288d1; font-size: 0.75rem; padding: 2px 6px;"><?php echo htmlspecialchars($p['turno'] ?? '-'); ?></span>
                        </td>
                        <td style="white-space: nowrap;">
                            <strong style="font-size: 0.9rem;"><?php echo date('d/m/Y', $limite_ts); ?></strong>
                            <small style="color: #64748b; display: block;">(Plazo: <?php echo $dias_prestamo_item; ?>d)</small>
                            <?php if ($dias_restantes < 0): ?>
                                <span class="status-badge" style="background-color: #d32f2f; color: white; font-weight: bold;">
                                    <span class="pulse-dot-danger"></span>Vencido (<?php echo abs($dias_restantes); ?>d)
                                </span>
                            <?php elseif ($dias_restantes === 0): ?>
                                <span class="status-badge" style="background-color: #f57c00; color: white; font-weight: bold;">
                                    <span class="pulse-dot-warning"></span>Vence Hoy
                                </span>
                            <?php elseif ($dias_restantes <= 2): ?>
                                <span class="status-badge" style="background-color: #ff9800; color: white;">
                                    <span class="pulse-dot-warning"></span>Vence en <?php echo $dias_restantes; ?> días
                                </span>
                            <?php else: ?>
                                <span class="status-badge" style="background-color: #2e7d32; color: white;">
                                    En término (<?php echo $dias_restantes; ?>d)
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space: nowrap; text-align: center;">
                            <button type="button" 
                               class="btn" 
                               style="background-color: #0288d1; color: white; padding: 6px 12px; font-size: 0.82rem; margin-right: 5px; display: inline-block; border-radius: 4px; border: none; cursor: pointer;" 
                               onclick="confirmarRenovacion(<?php echo $p['book_id']; ?>, '<?php echo addslashes($p['lector']); ?>', <?php echo $dias_prestamo_item; ?>)"
                               title="Extiende la fecha límite de devolución">
                                Renovar (+<?php echo $dias_prestamo_item; ?>d)
                            </button>
                            <a href="issue_books.php?return_book=<?php echo $p['book_id']; ?>" 
                               class="btn" 
                               style="background-color: #2e7d32; color: white; padding: 6px 12px; font-size: 0.82rem; display: inline-block; text-decoration: none; border-radius: 4px;" 
                               onclick="return confirm('¿Confirmar devolución del libro: <?php echo addslashes($p['titulo']); ?>?');">
                                Devolver
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($prestamos)): ?>
                    <tr><td colspan="7" style="text-align: center; padding: 25px; color: #666;">No hay préstamos activos en este momento.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- Pestaña 2: Logs / Historial de Movimientos -->
        <div id="paneLogs" style="display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h3 style="margin: 0;">Registro de Auditoría y Movimientos</h3>
                    <small style="color: #666;">Historial de préstamos, devoluciones y ciclo de vida de libros (altas, modificaciones y bajas)</small>
                </div>
            </div>

            <!-- Buscador y Filtros Avanzados de Registros -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px;">
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 10px;">
                    <div style="flex: 1; min-width: 250px; position: relative;">
                        <input type="text" id="logSearchInput" class="form-control" placeholder="Buscar por libro, autor, Nº inventario, lector, operador o acción..." oninput="filtrarLogs()" autocomplete="off" style="padding-left: 36px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%);">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                    <button type="button" class="btn" style="background: #64748b; color: white; font-size: 0.82rem; padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer;" onclick="limpiarFiltrosLogs()">Limpiar</button>
                </div>
                <!-- Filtros rápidos por tipo de acción -->
                <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: #475569; margin-right: 4px;">Filtrar por:</span>
                    <button type="button" class="btn-log-filter active-filter" data-filter="all" style="padding: 4px 10px; font-size: 0.8rem; background: #0288d1; color: white; border: 1px solid #0288d1; border-radius: 4px; cursor: pointer; font-weight: 600;" onclick="setLogActionFilter('all', this)">Todos</button>
                    <button type="button" class="btn-log-filter" data-filter="Prestamo" style="padding: 4px 10px; font-size: 0.8rem; background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setLogActionFilter('Prestamo', this)">Préstamos</button>
                    <button type="button" class="btn-log-filter" data-filter="Devolucion" style="padding: 4px 10px; font-size: 0.8rem; background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setLogActionFilter('Devolucion', this)">Devoluciones</button>
                    <button type="button" class="btn-log-filter" data-filter="Alta Libro" style="padding: 4px 10px; font-size: 0.8rem; background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setLogActionFilter('Alta Libro', this)">Libros Agregados</button>
                    <button type="button" class="btn-log-filter" data-filter="Edicion Libro" style="padding: 4px 10px; font-size: 0.8rem; background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setLogActionFilter('Edicion Libro', this)">Libros Editados</button>
                    <button type="button" class="btn-log-filter" data-filter="Baja Libro" style="padding: 4px 10px; font-size: 0.8rem; background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;" onclick="setLogActionFilter('Baja Libro', this)">Libros Eliminados</button>
                    <span id="logFilterCounter" style="margin-left: auto; font-size: 0.82rem; color: #64748b; font-weight: 500;">
                        Mostrando <strong id="logVisibleCount"><?php echo count($logs_movimientos); ?></strong> de <?php echo count($logs_movimientos); ?> registros
                    </span>
                </div>
            </div>

            <div class="table-responsive table-scroll-5">
            <table class="data-table" id="tablaLogsMovimientos">
                <thead>
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Acción</th>
                        <th>Nº Inv.</th>
                        <th>Libro</th>
                        <th>Alumno / Lector</th>
                        <th>Curso / Turno</th>
                        <th>Detalle / Plazo</th>
                        <th>Registrado Por</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs_movimientos as $log): ?>
                    <tr class="row-log" data-accion="<?php echo htmlspecialchars($log['accion']); ?>">
                        <td style="white-space: nowrap; font-size: 0.82rem; color: #555;">
                            <?php echo date('d/m/Y', strtotime($log['fecha_hora'])); ?><br>
                            <small style="color: #888;"><?php echo date('H:i', strtotime($log['fecha_hora'])); ?> hs</small>
                        </td>
                        <td style="white-space: nowrap;">
                            <?php if ($log['accion'] === 'Prestamo'): ?>
                                <span class="status-badge" style="background-color: #0288d1; color: white;">Préstamo</span>
                            <?php elseif ($log['accion'] === 'Devolucion'): ?>
                                <span class="status-badge" style="background-color: #2e7d32; color: white;">Devuelto</span>
                            <?php elseif ($log['accion'] === 'Alta Libro'): ?>
                                <span class="status-badge" style="background-color: #059669; color: white;">Libro Agregado</span>
                            <?php elseif ($log['accion'] === 'Edicion Libro'): ?>
                                <span class="status-badge" style="background-color: #d97706; color: white;">Libro Editado</span>
                            <?php elseif ($log['accion'] === 'Baja Libro'): ?>
                                <span class="status-badge" style="background-color: #dc2626; color: white;">Libro Eliminado</span>
                            <?php else: ?>
                                <span class="status-badge" style="background-color: #64748b; color: white;"><?php echo htmlspecialchars($log['accion']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($log['isbn'] ?? 'S/N'); ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($log['titulo'] ?? '[Libro]'); ?></strong>
                            <?php if (!empty($log['autor'])): ?>
                                <small style="display:block; color:#666;"><?php echo htmlspecialchars($log['autor']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (in_array($log['accion'], ['Alta Libro', 'Edicion Libro', 'Baja Libro'])): ?>
                                <span style="color: #94a3b8; font-style: italic; font-size: 0.85rem;">Gestión de Catálogo</span>
                            <?php else: ?>
                                <strong><?php echo htmlspecialchars($log['lector']); ?></strong>
                                <?php if (!empty($log['lector_documento'])): ?>
                                    <small style="display:block; font-size: 0.75rem; color:#777;">DNI: <?php echo htmlspecialchars($log['lector_documento']); ?></small>
                                <?php endif; ?>
                                <?php if (!empty($log['responsable'])): ?>
                                    <small style="display:inline-block; font-size: 0.76rem; color:#0288d1; background:#e0f2fe; padding:1px 6px; border-radius:3px; margin-top:3px;">
                                        <strong>Resp:</strong> <?php echo htmlspecialchars($log['responsable']); ?>
                                    </small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (in_array($log['accion'], ['Alta Libro', 'Edicion Libro', 'Baja Libro'])): ?>
                                <span style="color: #94a3b8;">-</span>
                            <?php else: ?>
                                <span><?php echo htmlspecialchars($log['curso'] ?? '-'); ?></span><br>
                                <?php if (!empty($log['turno'])): ?>
                                    <span class="status-badge" style="background: #e2e8f0; color: #334155; font-size: 0.75rem; padding: 1px 5px;"><?php echo htmlspecialchars($log['turno']); ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 0.82rem; white-space: nowrap;">
                            <?php if ($log['accion'] === 'Devolucion'): ?>
                                <span style="color: #2e7d32; font-weight: 600;">
                                    Entregado: <?php echo !empty($log['fecha_devolucion_real']) ? date('d/m/Y H:i', strtotime($log['fecha_devolucion_real'])) : date('d/m/Y', strtotime($log['fecha_hora'])); ?>
                                </span>
                            <?php elseif ($log['accion'] === 'Prestamo'): ?>
                                <span style="color: #0288d1; font-weight: 500;">
                                    Límite: <?php echo !empty($log['fecha_devolucion_esperada']) ? date('d/m/Y', strtotime($log['fecha_devolucion_esperada'])) : '-'; ?>
                                    <?php if (!empty($log['dias_prestamo'])): ?>
                                        <small style="color: #64748b;">(<?php echo (int)$log['dias_prestamo']; ?>d)</small>
                                    <?php endif; ?>
                                </span>
                            <?php elseif ($log['accion'] === 'Alta Libro'): ?>
                                <span style="color: #059669; font-size: 0.82rem; font-weight: 500;">Nuevo ingreso al catálogo</span>
                            <?php elseif ($log['accion'] === 'Edicion Libro'): ?>
                                <span style="color: #d97706; font-size: 0.82rem; font-weight: 500;">Ficha modificada</span>
                            <?php elseif ($log['accion'] === 'Baja Libro'): ?>
                                <span style="color: #dc2626; font-size: 0.82rem; font-weight: 500;">Ejemplar retirado</span>
                            <?php else: ?>
                                <span style="color: #94a3b8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 0.82rem; color: #475569;">
                            <?php echo htmlspecialchars($log['bibliotecario'] ?? 'Sistema'); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs_movimientos)): ?>
                    <tr id="noLogsRow">
                        <td colspan="8" style="text-align: center; padding: 25px; color: #666;">No hay movimientos registrados en el historial de logs.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<script>
// Estado de libros seleccionados en la transacción actual (Compatible con navegadores de Windows clásico)
var selectedBooks = {};

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderSelectedBooks() {
    var list = document.getElementById('selectedBooksList');
    var divResponsable = document.getElementById('divResponsable');
    var inputResponsable = document.getElementById('inputResponsable');
    var txtCantLibros = document.getElementById('txtCantLibros');
    var btnTxtCant = document.getElementById('btnTxtCant');

    if (!list) return;

    var bookIds = Object.keys(selectedBooks);

    if (bookIds.length === 0) {
        list.innerHTML = '<div id="noBooksSelectedNotice" style="padding: 12px 14px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; color: #64748b; font-size: 0.88rem;">' +
            'Busca y selecciona uno o más libros arriba para agregarlos a este préstamo.' +
        '</div>';
        if (divResponsable) divResponsable.style.display = 'none';
        if (inputResponsable) inputResponsable.required = false;
        if (btnTxtCant) btnTxtCant.textContent = '0 libros';
        return;
    }

    var html = '';
    var totalEjemplares = 0;

    for (var i = 0; i < bookIds.length; i++) {
        var id = bookIds[i];
        var b = selectedBooks[id];
        var cant = parseInt(b.cantidad, 10) || 1;
        totalEjemplares += cant;
        var maxDisp = b.maxCopias || 1;
        var autorTxt = b.autor ? '<span style="color:#64748b; font-size:0.82rem; display:block;">' + escapeHtml(b.autor) + '</span>' : '';
        var sigTxt = b.signatura ? '<span style="margin-left:8px; background:#eff6ff; color:#1d4ed8; padding:1px 6px; border-radius:4px; font-size:0.75rem; font-weight:600;">Sig: ' + escapeHtml(b.signatura) + '</span>' : '';
        var isbnTxt = b.isbn_editorial ? '<span style="margin-left:8px; font-size:0.75rem; color:#475569; font-family:monospace;">ISBN: ' + escapeHtml(b.isbn_editorial) + '</span>' : '';

        html += '<div class="selected-book-card" style="display:flex; align-items:center; justify-content:space-between; gap:12px; background:#fff; border:1px solid #cbd5e1; border-left:4px solid var(--color-primary); border-radius:6px; padding:10px 14px; flex-wrap:wrap; margin-bottom:8px;">' +
            '<div style="flex:1; min-width:200px;">' +
                '<strong style="color:#1e293b; font-size:0.95rem;">' + escapeHtml(b.titulo) + '</strong>' +
                autorTxt +
                '<div style="margin-top:2px;">' +
                    '<span style="font-size:0.78rem; color:#0288d1; font-weight:600;">Nº Inv: ' + escapeHtml(b.isbn || 'S/N') + '</span>' +
                    sigTxt +
                    isbnTxt +
                '</div>' +
            '</div>' +
            '<div style="display:flex; align-items:center; gap:8px; flex-wrap:nowrap;">' +
                '<label style="font-size:0.84rem; color:#475569; margin:0; font-weight:600; white-space:nowrap;">Copias:</label>' +
                '<input type="number" name="selected_books[' + b.id + '][cantidad]" value="' + cant + '" min="1" max="' + maxDisp + '" class="form-control" style="width:72px; padding:4px 8px; font-weight:bold; text-align:center;" onchange="updateBookCopies(' + b.id + ', this.value)" oninput="updateBookCopies(' + b.id + ', this.value)">' +
                '<span style="font-size:0.8rem; color:#64748b; white-space:nowrap;">(de ' + maxDisp + ' disp.)</span>' +
                '<button type="button" class="btn" style="background:#fee2e2; color:#dc2626; padding:5px 10px; font-size:0.85rem; border:none; border-radius:4px; cursor:pointer; margin-left:6px;" onclick="removeSelectedBook(' + b.id + ')" title="Quitar este libro">Quitar</button>' +
            '</div>' +
        '</div>';
    }

    list.innerHTML = html;

    // Actualizar indicador en el botón
    if (btnTxtCant) {
        btnTxtCant.textContent = totalEjemplares === 1 ? '1 libro' : (totalEjemplares + ' libros');
    }

    // Regla de Negocio: Si lleva más de 1 libro/copia, aparece el campo Responsable y se vuelve obligatorio
    if (totalEjemplares > 1) {
        if (divResponsable) divResponsable.style.display = 'block';
        if (inputResponsable) inputResponsable.required = true;
        if (txtCantLibros) txtCantLibros.textContent = totalEjemplares;
    } else {
        if (divResponsable) divResponsable.style.display = 'none';
        if (inputResponsable) inputResponsable.required = false;
    }
}

function updateBookCopies(id, val) {
    if (selectedBooks[id]) {
        var n = parseInt(val, 10) || 1;
        var max = selectedBooks[id].maxCopias || 1;
        if (n < 1) n = 1;
        if (n > max) n = max;
        selectedBooks[id].cantidad = n;
        renderSelectedBooks();
    }
}

function removeSelectedBook(id) {
    delete selectedBooks[id];
    renderSelectedBooks();
}

document.addEventListener('DOMContentLoaded', function() {
    var bookSearchInput = document.getElementById('bookSearchInput');
    var bookSearchResults = document.getElementById('bookSearchResults');
    var formIssue = document.getElementById('formIssueBook');
    var searchTimeout = null;
    var searchXHR = null;

    function renderSearchResults(data) {
        bookSearchResults.innerHTML = '';
        if (data && data.length > 0) {
            for (var i = 0; i < data.length; i++) {
                (function(book) {
                    var div = document.createElement('div');
                    div.style.padding = '10px 14px';
                    div.style.borderBottom = '1px solid #eee';

                    var copiasDisp = parseInt(book.copias_disponibles, 10) || 0;
                    var isDisponible = (book.estado === 'Disponible');
                    var autorTxt = book.autor ? ' — <span style="color:#475569;">' + escapeHtml(book.autor) + '</span>' : '';
                    var catTxt = book.categoria ? '<span style="background:#f1f5f9; color:#475569; padding:1px 6px; border-radius:4px; font-size:0.75rem; margin-left:6px;" title="Materia">' + escapeHtml(book.categoria) + '</span>' : '';
                    var sigTxt = book.signatura ? '<span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:1px 6px; border-radius:4px; font-size:0.75rem; font-weight:600; margin-left:6px;">Sig: ' + escapeHtml(book.signatura) + '</span>' : '';
                    var isbnTxt = book.isbn_editorial ? '<span style="background:#f8fafc; color:#334155; border:1px solid #e2e8f0; padding:1px 6px; border-radius:4px; font-size:0.75rem; font-family:monospace; margin-left:6px;">ISBN: ' + escapeHtml(book.isbn_editorial) + '</span>' : '';

                    var badgeHtml = '';
                    if (isDisponible) {
                        if (copiasDisp > 1) {
                            badgeHtml = '<span style="float:right; background:#e0f2fe; color:#0284c7; padding:2px 8px; border-radius:12px; font-size:0.78rem; font-weight:600;">' + copiasDisp + ' disponibles</span>';
                        } else {
                            badgeHtml = '<span style="float:right; background:#f0fdf4; color:#16a34a; padding:2px 8px; border-radius:12px; font-size:0.78rem; font-weight:600;">Disponible</span>';
                        }
                        div.style.cursor = 'pointer';
                        div.onmouseover = function() { div.style.background = '#f8fafc'; };
                        div.onmouseout = function() { div.style.background = 'white'; };
                    } else {
                        var estadoTxt = book.estado || 'No disponible';
                        badgeHtml = '<span style="float:right; background:#fee2e2; color:#dc2626; padding:2px 8px; border-radius:12px; font-size:0.78rem; font-weight:600;">No disponible (' + escapeHtml(estadoTxt) + ')</span>';
                        div.style.background = '#fff5f5';
                        div.style.cursor = 'not-allowed';
                    }

                    div.innerHTML = badgeHtml +
                        '<div>' +
                            '<strong style="color:' + (isDisponible ? '#1e293b' : '#991b1b') + ';">' + escapeHtml(book.titulo) + '</strong>' +
                            catTxt +
                            autorTxt +
                        '</div>' +
                        '<div style="font-size:0.82rem; margin-top:3px; color:#64748b; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">' +
                            '<span>Nº Inv: <strong style="color:' + (isDisponible ? '#0284c7' : '#991b1b') + ';">' + escapeHtml(book.isbn || 'S/N') + '</strong></span>' +
                            sigTxt +
                            isbnTxt +
                            '<span style="color: #94a3b8;">ID: #' + escapeHtml(book.id) + '</span>' +
                        '</div>';

                    div.onclick = function() {
                        if (!isDisponible) {
                            alert('El ejemplar "' + book.titulo + '" (Nº Inv: ' + (book.isbn || 'S/N') + ') no se puede prestar porque su estado actual es "' + book.estado + '".\n\nSi el libro se encuentra físicamente en la biblioteca, cambie su estado a "Disponible" desde "Gestión de Libros".');
                            return;
                        }

                        if (selectedBooks[book.id]) {
                            if (selectedBooks[book.id].cantidad < copiasDisp) {
                                selectedBooks[book.id].cantidad++;
                            }
                        } else {
                            selectedBooks[book.id] = {
                                id: book.id,
                                titulo: book.titulo,
                                autor: book.autor,
                                isbn: book.isbn,
                                signatura: book.signatura,
                                isbn_editorial: book.isbn_editorial,
                                maxCopias: copiasDisp,
                                cantidad: 1
                            };
                        }
                        bookSearchInput.value = '';
                        bookSearchResults.style.display = 'none';
                        renderSelectedBooks();
                    };

                    bookSearchResults.appendChild(div);
                })(data[i]);
            }
            bookSearchResults.style.display = 'block';
        } else {
            bookSearchResults.innerHTML = '<div style="padding:10px 14px; color:#666;">No se encontraron libros por título, autor, materia, signatura, ISBN o número de inventario.</div>';
            bookSearchResults.style.display = 'block';
        }
    }

    function doSearch() {
        if (!bookSearchInput) return;
        var query = bookSearchInput.value.replace(/^\s+|\s+$/g, '');

        if (query.length < 2) {
            bookSearchResults.style.display = 'none';
            return;
        }

        if (searchXHR) {
            searchXHR.abort();
        }

        if (window.XMLHttpRequest) {
            searchXHR = new XMLHttpRequest();
        } else {
            searchXHR = new ActiveXObject("Microsoft.XMLHTTP");
        }

        var url = '../api/search_books_json.php?q=' + encodeURIComponent(query);
        searchXHR.open('GET', url, true);
        searchXHR.onreadystatechange = function() {
            if (searchXHR.readyState === 4) {
                if (searchXHR.status === 200) {
                    try {
                        var data = JSON.parse(searchXHR.responseText);
                        renderSearchResults(data);
                    } catch (e) {
                        console.error('Error parseando JSON de libros:', e);
                    }
                }
            }
        };
        searchXHR.send();
    }

    if (bookSearchInput) {
        var onInputSearch = function() {
            if (searchTimeout) clearTimeout(searchTimeout);
            searchTimeout = setTimeout(doSearch, 200);
        };
        bookSearchInput.oninput = onInputSearch;
        bookSearchInput.onkeyup = onInputSearch;

        // Ocultar resultados al hacer click fuera
        document.addEventListener('click', function(e) {
            if (e.target !== bookSearchInput && e.target !== bookSearchResults) {
                bookSearchResults.style.display = 'none';
            }
        });
    }

    // Validación al enviar el formulario
    if (formIssue) {
        formIssue.onsubmit = function(e) {
            var bookIds = Object.keys(selectedBooks);
            if (bookIds.length === 0) {
                if (e && e.preventDefault) e.preventDefault();
                alert('Debes buscar y seleccionar al menos un libro para registrar el préstamo.');
                if (bookSearchInput) bookSearchInput.focus();
                return false;
            }

            var total = 0;
            for (var k = 0; k < bookIds.length; k++) {
                total += (parseInt(selectedBooks[bookIds[k]].cantidad, 10) || 1);
            }

            var inputResponsable = document.getElementById('inputResponsable');
            if (total > 1 && inputResponsable && !inputResponsable.value.replace(/^\s+|\s+$/g, '')) {
                if (e && e.preventDefault) e.preventDefault();
                alert('Para préstamos de más de 1 libro/copia, es obligatorio indicar el Docente o Adulto Responsable.');
                inputResponsable.focus();
                return false;
            }
            return true;
        };
    }

    // Comprobar si se solicitó la pestaña de logs por parámetro URL (?tab=logs) sin depender de URLSearchParams
    if (window.location.search && window.location.search.indexOf('tab=logs') !== -1) {
        switchLoanTab('logs');
    }
});

// Función para alternar entre Préstamos Activos y Logs / Historial
function switchLoanTab(tabName) {
    var paneActivos = document.getElementById('paneActivos');
    var paneLogs = document.getElementById('paneLogs');
    var tabActivosBtn = document.getElementById('tabActivosBtn');
    var tabLogsBtn = document.getElementById('tabLogsBtn');

    if (!paneActivos || !paneLogs) return;

    if (tabName === 'logs') {
        paneActivos.style.display = 'none';
        paneLogs.style.display = 'block';
        if (tabActivosBtn) tabActivosBtn.className = tabActivosBtn.className.replace(/\bactive\b/g, '').replace(/^\s+|\s+$/g, '');
        if (tabLogsBtn && tabLogsBtn.className.indexOf('active') === -1) {
            tabLogsBtn.className += ' active';
        }
    } else {
        paneActivos.style.display = 'block';
        paneLogs.style.display = 'none';
        if (tabLogsBtn) tabLogsBtn.className = tabLogsBtn.className.replace(/\bactive\b/g, '').replace(/^\s+|\s+$/g, '');
        if (tabActivosBtn && tabActivosBtn.className.indexOf('active') === -1) {
            tabActivosBtn.className += ' active';
        }
    }
}

// Filtrar filas de préstamos por Turno en el cliente (Vanilla JS ES5)
function filterTurnoTable(turnoDeseado, clickedBtn) {
    var rows = document.querySelectorAll('.row-prestamo');
    for (var i = 0; i < rows.length; i++) {
        var row = rows[i];
        var rowTurno = row.getAttribute('data-turno') || '';
        if (turnoDeseado === 'todos' || rowTurno.toLowerCase() === turnoDeseado.toLowerCase()) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
    // Actualizar estilo visual de los botones de filtro
    if (clickedBtn && clickedBtn.parentNode) {
        var buttons = clickedBtn.parentNode.getElementsByTagName('button');
        for (var b = 0; b < buttons.length; b++) {
            buttons[b].style.background = 'transparent';
            buttons[b].style.color = '#475569';
        }
        clickedBtn.style.background = '#0288d1';
        clickedBtn.style.color = '#ffffff';
    }
}

// Control del plazo de préstamo editable (Días)
function setDiasPrestamo(dias, btn) {
    var input = document.getElementById('inputDiasPrestamo');
    if (input) {
        input.value = dias;
        updateDiasLabel(dias);
    }
    var btns = document.querySelectorAll('.btn-dias-preset');
    for (var i = 0; i < btns.length; i++) {
        btns[i].style.background = '#e2e8f0';
        btns[i].style.color = '#334155';
        btns[i].style.borderColor = '#cbd5e1';
        btns[i].style.fontWeight = 'normal';
    }
    if (btn) {
        btn.style.background = '#0288d1';
        btn.style.color = '#ffffff';
        btn.style.borderColor = '#0288d1';
        btn.style.fontWeight = '600';
    }
}

function updateDiasLabel(val) {
    var dias = parseInt(val, 10);
    var label = document.getElementById('labelDiasTexto');
    var btnDias = document.getElementById('btnTxtDias');
    var texto = '';
    if (isNaN(dias) || dias < 1) {
        texto = 'Plazo inválido';
    } else if (dias === 1) {
        texto = '1 día (Express)';
    } else if (dias === 7) {
        texto = '7 días (1 semana)';
    } else if (dias === 14) {
        texto = '14 días (2 semanas)';
    } else {
        texto = dias + ' días';
    }
    if (label) label.textContent = texto;
    if (btnDias) btnDias.textContent = (isNaN(dias) || dias < 1) ? '7 días' : (dias + (dias === 1 ? ' día' : ' días'));
}

// Diálogo interactivo de renovación con plazo editable
function confirmarRenovacion(bookId, lector, diasOrig) {
    var promptMsg = "¿Por cuántos días deseas renovar el préstamo de '" + lector + "'?\n\n(Ingresa la cantidad de días adicionales. Por defecto: " + diasOrig + " días):";
    var val = prompt(promptMsg, diasOrig);
    if (val !== null) {
        var dias = parseInt(val, 10);
        if (isNaN(dias) || dias < 1) {
            dias = diasOrig;
        }
        window.location.href = "issue_books.php?renew_book=" + bookId + "&days=" + dias;
    }
}

// -------------------------------------------------------------
// Buscador y Filtros en Tiempo Real para la Pestaña de Logs
// -------------------------------------------------------------
var currentLogActionFilter = 'all';

function setLogActionFilter(action, btn) {
    currentLogActionFilter = action;
    var btns = document.querySelectorAll('.btn-log-filter');
    for (var i = 0; i < btns.length; i++) {
        btns[i].style.background = '#e2e8f0';
        btns[i].style.color = '#475569';
        btns[i].style.borderColor = '#cbd5e1';
        btns[i].style.fontWeight = 'normal';
    }
    if (btn) {
        btn.style.background = '#0288d1';
        btn.style.color = '#ffffff';
        btn.style.borderColor = '#0288d1';
        btn.style.fontWeight = '600';
    }
    filtrarLogs();
}

function filtrarLogs() {
    var searchInput = document.getElementById('logSearchInput');
    var query = searchInput ? (searchInput.value || '').toLowerCase().replace(/^\s+|\s+$/g, '') : '';
    var rows = document.querySelectorAll('.row-log');
    var visibleCount = 0;

    for (var i = 0; i < rows.length; i++) {
        var row = rows[i];
        var rowAction = row.getAttribute('data-accion') || '';
        var rowText = (row.textContent || row.innerText || '').toLowerCase();

        var matchAction = (currentLogActionFilter === 'all' || rowAction === currentLogActionFilter);
        var matchText = (!query || rowText.indexOf(query) !== -1);

        if (matchAction && matchText) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    }

    var countElem = document.getElementById('logVisibleCount');
    if (countElem) {
        countElem.textContent = visibleCount;
    }
}

function limpiarFiltrosLogs() {
    var input = document.getElementById('logSearchInput');
    if (input) {
        input.value = '';
    }
    var allBtn = document.querySelector('.btn-log-filter[data-filter="all"]');
    setLogActionFilter('all', allBtn);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
