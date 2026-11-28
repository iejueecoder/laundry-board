-- WebBlast | Phase 1.5 | Initial demo data
-- Import once into the selected database after schema.sql.
-- LOCAL DEMO ONLY: all accounts are fictional and passwords are bcrypt hashes.
-- For public hosting, provision separate accounts with fresh private passwords.
-- Do not import twice or into a database containing existing demo rows.
START TRANSACTION;

INSERT INTO `machine` (machine_label, machine_status) VALUES
('Machine 1', 'available'),
('Machine 2', 'available'),
('Machine 3', 'available'),
('Machine 4', 'available'),
('Machine 5', 'available'),
('Machine 6', 'available');

INSERT INTO `user` (user_fullname, user_email, user_pass, user_role) VALUES
('Demo Admin', 'admin@example.com', '$2y$12$KLtpMAYwNkvSFakjrrDFvuNgrToHNb9x1mNMQPXdmCuJwGkcwl8lS', 'admin'),
('Demo Student 1', 'student1@example.com', '$2y$12$7i43WdkPr7e.TlxZR8A3Qe1vmVSp6cYl8WK1LOsg1rDjuGnA8bFSK', 'student'),
('Demo Student 2', 'student2@example.com', '$2y$12$Dpq97f1GZWlwcPWUxYlTb.02xpbn7ZvlWNd1a6cq7C97CmqLeVEl2', 'student');

COMMIT;
