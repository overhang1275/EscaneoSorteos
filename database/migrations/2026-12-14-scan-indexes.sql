-- Ejecutar una sola vez en las bases ya existentes.
-- Para instalaciones nuevas, los índices ya están en base2.0.sql.
ALTER TABLE tb_tickets
    ADD INDEX idx_tb_tickets_cartera_control (cartera, control),
    ADD INDEX idx_tb_tickets_cartera_estado_control (cartera, se_escaneo, control),
    ADD INDEX idx_tb_tickets_cartera_boleto (cartera, boleto);
