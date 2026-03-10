-- ============================================
-- CONSULTAS ÚTILES PARA MONITOREAR EL SISTEMA
-- ============================================

-- 1. VER TODOS LOS PAGOS PENDIENTES
-- Útil para ver qué pagos están esperando ser procesados
SELECT 
    syncID,
    characterID,
    character_name,
    type,
    itemID,
    amount,
    created_at
FROM sync_payments
WHERE status = 'pending'
ORDER BY created_at DESC;

-- ============================================

-- 2. VER PAGOS PROCESADOS EN LOS ÚLTIMOS 7 DÍAS
-- Útil para auditoría y verificación
SELECT 
    syncID,
    characterID,
    character_name,
    type,
    amount,
    created_at,
    processed_at,
    TIMEDIFF(processed_at, created_at) as tiempo_procesamiento
FROM sync_payments
WHERE status = 'processed' 
AND processed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY processed_at DESC;

-- ============================================

-- 3. VER MULTAS PAGADAS POR UN JUGADOR (DESDE LA WEB)
-- Reemplaza CHARACTERID con el ID del personaje
SELECT 
    m.ind,
    m.characterID,
    c.characterName,
    m.cantidad,
    m.estado,
    m.pagado,
    m.razon,
    sp.created_at as fecha_pago_web,
    sp.processed_at as fecha_procesada
FROM multas m
INNER JOIN characters c ON m.characterID = c.characterID
LEFT JOIN sync_payments sp ON m.ind = sp.itemID AND sp.type = 'fine'
WHERE m.characterID = CHARACTERID
ORDER BY m.fecha DESC;

-- ============================================

-- 4. VER PRÉSTAMOS PAGADOS POR UN JUGADOR (DESDE LA WEB)
-- Reemplaza CHARACTERID con el ID del personaje
SELECT 
    p.prestamoID,
    p.characterID,
    c.characterName,
    p.cantidad,
    p.pagado,
    p.tipo,
    sp.created_at as fecha_pago_web,
    sp.processed_at as fecha_procesada
FROM prestamos p
INNER JOIN characters c ON p.characterID = c.characterID
LEFT JOIN sync_payments sp ON p.prestamoID = sp.itemID AND sp.type = 'loan'
WHERE p.characterID = CHARACTERID
ORDER BY sp.created_at DESC;

-- ============================================

-- 5. ESTADÍSTICAS DE PAGOS POR TIPO
-- Muestra cuántos pagos de cada tipo se han procesado
SELECT 
    type,
    COUNT(*) as total_pagos,
    SUM(amount) as total_dinero,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pendientes,
    COUNT(CASE WHEN status = 'processed' THEN 1 END) as procesados
FROM sync_payments
GROUP BY type;

-- ============================================

-- 6. VER PAGOS DE UN USUARIO (POR USERID)
-- Muestra todos los pagos realizados por un usuario en cualquier personaje
SELECT 
    sp.syncID,
    sp.characterID,
    sp.character_name,
    sp.type,
    sp.amount,
    sp.status,
    sp.created_at,
    sp.processed_at
FROM sync_payments sp
WHERE sp.userID = USERID
ORDER BY sp.created_at DESC;

-- ============================================

-- 7. PAGOS QUE TARDARON MÁS EN PROCESARSE
-- Útil para detectar problemas de sincronización
SELECT 
    syncID,
    character_name,
    type,
    amount,
    created_at,
    processed_at,
    TIMESTAMPDIFF(SECOND, created_at, processed_at) as segundos_espera
FROM sync_payments
WHERE status = 'processed'
ORDER BY segundos_espera DESC
LIMIT 20;

-- ============================================

-- 8. CONTAR PAGOS NO PROCESADOS POR PERSONAJE
-- Muestra si algún jugador tiene pagos olvidados
SELECT 
    characterID,
    character_name,
    COUNT(*) as pagos_pendientes,
    SUM(amount) as cantidad_total,
    MAX(created_at) as ultimo_pago
FROM sync_payments
WHERE status = 'pending'
GROUP BY characterID
ORDER BY pagos_pendientes DESC;

-- ============================================

-- 9. LIMPIAR PAGOS CANCELADOS MÁS DE 30 DÍAS
-- CUIDADO: Esta consulta BORRA datos
-- DELETE FROM sync_payments 
-- WHERE status = 'cancelled' 
-- AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- ============================================

-- 10. RESTAURAR UN PAGO A ESTADO PENDIENTE
-- En caso de que falte procesar un pago por error
-- UPDATE sync_payments 
-- SET status = 'pending', processed_at = NULL 
-- WHERE syncID = SYNCID;

-- ============================================

-- 11. VER INTEGRACIÓN DE MULTAS CON SYNC_PAYMENTS
SELECT 
    m.ind,
    m.characterID,
    c.characterName,
    m.cantidad,
    m.pagado,
    m.estado,
    sp.syncID,
    sp.status,
    sp.created_at,
    sp.amount as pago_registrado
FROM multas m
INNER JOIN characters c ON m.characterID = c.characterID
LEFT JOIN sync_payments sp ON m.ind = sp.itemID AND sp.type = 'fine'
WHERE sp.syncID IS NOT NULL
ORDER BY sp.created_at DESC
LIMIT 20;

-- ============================================

-- 12. VER INTEGRACIÓN DE PRÉSTAMOS CON SYNC_PAYMENTS
SELECT 
    p.prestamoID,
    p.characterID,
    c.characterName,
    p.cantidad,
    p.pagado,
    p.tipo,
    sp.syncID,
    sp.status,
    sp.created_at,
    sp.amount as pago_registrado
FROM prestamos p
INNER JOIN characters c ON p.characterID = c.characterID
LEFT JOIN sync_payments sp ON p.prestamoID = sp.itemID AND sp.type = 'loan'
WHERE sp.syncID IS NOT NULL
ORDER BY sp.created_at DESC
LIMIT 20;

-- ============================================

-- 13. VERIFICAR CONSISTENCIA: DINERO RESTADO EN WEB vs PAGOS REGISTRADOS
-- Muestra si hay discrepancias
SELECT 
    sp.characterID,
    c.characterName,
    sp.type,
    SUM(sp.amount) as total_pagado_web,
    COUNT(*) as numero_pagos
FROM sync_payments sp
INNER JOIN characters c ON sp.characterID = c.characterID
WHERE sp.status = 'processed'
GROUP BY sp.characterID, sp.type
ORDER BY sp.characterID;

-- ============================================

-- 14. PAGOS REALIZADOS EN LA ÚLTIMA HORA
SELECT 
    syncID,
    character_name,
    type,
    amount,
    status,
    created_at
FROM sync_payments
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
ORDER BY created_at DESC;

-- ============================================

-- 15. ESTADÍSTICAS COMPLETAS DEL SISTEMA
SELECT 
    'Total de pagos registrados' as descripcion,
    COUNT(*) as valor
FROM sync_payments
UNION ALL
SELECT 
    'Pagos pendientes',
    COUNT(*)
FROM sync_payments
WHERE status = 'pending'
UNION ALL
SELECT 
    'Pagos procesados',
    COUNT(*)
FROM sync_payments
WHERE status = 'processed'
UNION ALL
SELECT 
    'Dinero total pagado ($)',
    SUM(amount)
FROM sync_payments
WHERE status = 'processed'
UNION ALL
SELECT 
    'Multas pagadas (#)',
    COUNT(*)
FROM sync_payments
WHERE type = 'fine' AND status = 'processed'
UNION ALL
SELECT 
    'Préstamos pagados (#)',
    COUNT(*)
FROM sync_payments
WHERE type = 'loan' AND status = 'processed';

-- ============================================
-- MANTENIMIENTO AUTOMÁTICO
-- ============================================

-- Para ejecutar automáticamente cada noche, usar un evento MySQL:
-- CREATE EVENT limpiar_pagos_antiguos
-- ON SCHEDULE EVERY 1 DAY
-- STARTS CURRENT_TIMESTAMP
-- DO
--   DELETE FROM sync_payments 
--   WHERE status = 'processed' 
--   AND processed_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
