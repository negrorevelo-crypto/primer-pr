# 04. Modelo de datos — propuesta conceptual

Este modelo es preliminar y debe convertirse en migraciones tras aprobar la especificación y comprobar el motor disponible.

## Entidades sugeridas
- `users`: id interno, email normalizado, hash de contraseña, resultado de elegibilidad 18+ (sin guardar fecha de nacimiento), estado de cuenta, verificación y marcas de tiempo.
- `profiles`: user_id, nombre normalizado que puede repetirse, avatar/foto, ciudad, zona y preferencias visibles.
- `interests`: catálogo de intereses.
- `user_interests`: relación usuario-interés.
- `availability`: user_id, estado, preferencias y actualización.
- `connection_proposals`: emisor, receptor, modalidad, estado, expiración, marcas de tiempo.
- `meetings`: propuesta, modalidad (presencial/audio/video), fecha/hora, lugar público cuando sea presencial, estado y cancelación.
- `meeting_feedback`: encuentro, evaluador, realización, experiencia privada, deseo de repetir e intereses similares.
- `favorites`: usuario que marca favorito, usuario favorito, fecha; único por pareja ordenada según regla de producto.
- `blocks`: bloqueador, bloqueado, fecha; impedir propuestas y ocultar resultados conforme a política.
- `reports`: denunciante, usuario reportado, categoría, descripción mínima, estado y marcas de tiempo; acceso restringido.
- `communities`: creador, nombre, descripción, configuración de acceso y fechas.
- `community_members`: comunidad, usuario, rol, estado y consentimiento para aparecer disponible.
- `invitations`: token hash, comunidad o invitación directa, creador, expiración y uso.
- `email_tokens`: usuario, hash de token, propósito, expiración y consumo.
- `security_events`: evento, actor cuando corresponda, datos técnicos mínimos y fecha.
- `subscription_plans`: código, versión inmutable, precio en unidad menor, moneda, periodicidad, beneficios y vigencia.
- `subscriptions`: usuario, versión del plan, proveedor, ID externo de suscripción, estado, fechas del periodo, próxima renovación/cancelación, versión de condiciones y consentimiento.
- `payment_transactions`: suscripción, proveedor, ID externo de pago/factura, referencia interna única, importe en unidad menor, moneda, estado, fechas y datos mínimos de reembolso/contracargo.
- `payment_webhook_events`: proveedor, ID único de evento, tipo, resultado de validación de firma, fechas de recepción/procesamiento y datos mínimos para auditoría; deduplicar por ID.
- `billing_documents`: referencia y estado del documento tributario/comprobante, identificador externo y relación con ciclo de suscripción/pago, según el flujo fiscal aprobado.

## Reglas de integridad
- IDs internos no dependen del nombre público.
- Índice único sobre email normalizado.
- El nombre visible puede repetirse; no imponer índice único sobre el nombre de perfil.
- Claves foráneas donde sean compatibles con el diseño.
- Transacciones para aceptar propuestas y evitar duplicados.
- Unicidad de propuestas activas incompatibles por pareja/reglas de negocio.
- Feedback accesible únicamente al autor y a procesos estrictamente autorizados.
- Eliminación/cierre de cuenta debe contemplar dependencias, retención legal y anonimización cuando proceda.
- No guardar número completo de tarjeta, CVV ni secretos de la pasarela; conservar IDs externos y metadatos estrictamente necesarios.
- Validar firma de webhooks, procesarlos idempotentemente y consultar el estado final en servidor cuando corresponda; el retorno del checkout no acredita el pago.
- No activar ni extender acceso pagado por un evento duplicado, no autenticado o aún pendiente.

## Esquema implementado (v0.3)
Migraciones en `database/migrations/` (001–004). Tablas: `users`, `profiles`, `email_verification_tokens`, `password_reset_tokens`, `login_rate_limits`, `action_rate_limits`, `cities`, `interests`, `user_interests`, `connection_requests`, `connections`, `plans`, `plan_changes`, `plan_feedback`, `favorites`, `blocks`, `reports`, `moderation_actions`, `appeals`, `notifications`, `email_outbox`, `security_events`.
- Estados de plan: `proposed`, `awaiting_link`, `confirmed`, `rejected`, `expired`, `cancelled`, `superseded`, `withdrawn`.
- Estados de cuenta: `active`, `suspended`, `banned`, `closed`; rol `member` o `moderator`.
- No se guarda la fecha de nacimiento, solo `adult_confirmed_at`. Los tokens se guardan como hash SHA-256.
- Se eliminó la unicidad del nombre de perfil (D-029) y los campos de texto libre de ciudad e intereses; la ciudad es una referencia al catálogo `cities`.

## Decisiones de esquema pendientes
- Collation y normalización Unicode de nombres.
- Si los correos pueden cambiarse y cómo verificarlos.
- Estados y transiciones formales.
- Plazos de expiración.
- Política de retención y eliminación.
- Si se separan fotos públicas de privadas y cómo se sirven.
- Modelo gratuito/pago, planes, precios, periodicidad, periodo de prueba, renovación, cancelación, reembolsos, pagos fallidos, impuestos y facturación.
- Selección de pasarela y requisitos de cuenta de comercio, APIs/webhooks, conciliación y tratamiento contable/jurídico.
