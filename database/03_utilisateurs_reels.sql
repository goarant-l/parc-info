-- =====================================================================
--  BTSInventory - comptes REELS de la classe (24 comptes : 15 élèves, 8 professeurs, 1 administrateur)
--  À importer APRES 01_schema.sql et 02_donnees.sql (optionnel).
--
--  DONNEES PERSONNELLES : ne publiez pas ce fichier sur un dépôt GitHub public.
--
--  Identifiant = nom-initiale du prénom (ex. goarant-l), comme l'adresse du lycée.
--  Mots de passe provisoires : fichier comptes_provisoires.csv (remis séparément, hors du projet).
--  Avec l'Active Directory (auth_mode = 'ldap'), ces lignes sont reprises à la 1re connexion
--  (le mot de passe local est alors effacé et le niveau vient du groupe AD).
--  Relançable sans risque : un identifiant déjà présent est ignoré.
-- =====================================================================

USE parc_info;

INSERT IGNORE INTO utilisateurs (login, nom, prenom, mot_de_passe, niveau, source, salle_id, actif) VALUES
  ('quimerch-g', 'QUIMERCH', 'Gwenolé', '$2y$10$EsMQJzYATyjfkx/N2.CmiOopdmkpQojRq22eCC9WOzLY1O6F5UHRy', 3, 'local', NULL, 1),
  ('binet-j', 'BINET', 'Jean-Baptiste', '$2y$10$klwj0WA/DNrdUm8x.frzDeShAPgG.ag4kxuJjCgtB4Jx7qpZOubaK', 2, 'local', 1, 1),
  ('boczkowski-n', 'BOCZKOWSKI', 'Nathan', '$2y$10$Oom6i85otok/RWbDKkKr2OL1yQu2IBm1Xv7XI6tNyofUBcMuqVEvW', 2, 'local', 1, 1),
  ('cadour-y', 'CADOUR', 'Yves', '$2y$10$AMxEm7YPLkc4JGT5P6n7teUsQama8BnZb8.u34QJEWbLA.Hd7f0i.', 2, 'local', 1, 1),
  ('cardinal-m', 'CARDINAL', 'Morgane', '$2y$10$cqBWhA4WH1NRk/x/agAoHed.S3lOZt2r0tLwoVr38ODAveazMOVuO', 2, 'local', 1, 1),
  ('gueguen-x', 'GUEGUEN', 'Xavier', '$2y$10$22B5RqHtae.AC6jAM234m.McuwybsgRx0SIF.iKoigE0bBZbLLTpG', 2, 'local', 1, 1),
  ('huve-m', 'HUVE', 'Michel', '$2y$10$6ToUZ8BNqZjWTcPnmz9Eteljks/3ij17QL5Isfmy8eiJGxlAdAUs6', 2, 'local', 1, 1),
  ('peinte-g', 'PEINTE', 'Gweltaz', '$2y$10$DkqaoiaIDxXFavCdydiNiOXEDza7CEkKtJKsrxQe6QahuN3.3hrJ2', 2, 'local', 1, 1),
  ('piton-c', 'PITON', 'Caroline', '$2y$10$VzCu8XmB0Rps0ZQew/TnpeiProA8jnKcjd0.BSnj1iQnsJ3SeJCCm', 2, 'local', 1, 1),
  ('baheux-p', 'BAHEUX', 'Paul', '$2y$10$xIUwKEfDzIHS.cLjMQkbc.SUGg9WlS8h36DLdPaoO9sX0xX2uR5uS', 1, 'local', NULL, 1),
  ('belbeoch-n', 'BELBEOCH', 'Nicolas', '$2y$10$y4eL4fanHfcOa9Rdp5SrGuC/uIZ5DyAJwPAeieF1HLROQaJFDzMdW', 1, 'local', NULL, 1),
  ('coz-j', 'COZ', 'Juliette', '$2y$10$6euBVblCCQJ9fbj7DLcH1uHKLdfzKdoA0yXss/AdUvfDeCFgfABAm', 1, 'local', NULL, 1),
  ('gargadennec-m', 'GARGADENNEC', 'Maël', '$2y$10$JDD/JnInCj.o1K5ZD5Y1.u6Oh.r6kjdtNEYN0CQ0gV9dywmXC271.', 1, 'local', NULL, 1),
  ('goarant-l', 'GOARANT', 'Lorène', '$2y$10$goJ2YmcGdko98jyspzq6t.m5gczTl2W0gAL/3nfqSfr99qkhBNJjW', 1, 'local', NULL, 1),
  ('lavieille-d', 'LAVIEILLE', 'Dylan', '$2y$10$L5FjYc/02G.pf7JcQRZuU./pHoESPSGDBO00O5jbyFBOp1RX.wuZu', 1, 'local', NULL, 1),
  ('le-goff-e', 'LE GOFF', 'Ethan', '$2y$10$8G0AhVBrciApIa883.pdKuaIOcG8rxqSQNxUbixfrbJgKegAGsp72', 1, 'local', NULL, 1),
  ('le-goff-r', 'LE GOFF', 'Romain', '$2y$10$KZFa1w7J7luxhYu48Q3gBOS7EomhVkpgboYRKHDQI74RSlfeR/E6S', 1, 'local', NULL, 1),
  ('le-verge-c', 'LE VERGE', 'Cédric', '$2y$10$9.ICKhxGgKxnicUWsfwdIuFWRMzOM0bCv4QIrCNCVq3tsu3Cg8tC2', 1, 'local', NULL, 1),
  ('mekhfi-a', 'MEKHFI', 'Adam', '$2y$10$IB8eKbinP.m2v/Ki6gDXeua.EUpafC/uwNB9Qgc9CIjjcem1UX50a', 1, 'local', NULL, 1),
  ('morvan-g', 'MORVAN', 'Gaël', '$2y$10$nwtzuCmxixy/HFV2/lXPQ.Nbx4XPPH45AzpcrPIRAR6IapBk7wf0O', 1, 'local', NULL, 1),
  ('philippe-durand-e', 'PHILIPPE DURAND', 'Emy', '$2y$10$Cc/ebqbF6ro8XwH2TzBbnu5LNxVqUohLaAlNm0UDlSnVVwPgP6ptO', 1, 'local', NULL, 1),
  ('piron-a', 'PIRON', 'Alexandre', '$2y$10$R4sWZPx9hga129777FszvueRnifnzUhz6wzEcn3a/cPmnprLVmS.a', 1, 'local', NULL, 1),
  ('quiniou-diraison-g', 'QUINIOU DIRAISON', 'Gurvan', '$2y$10$cP7dFtC0i.YKSaib5xkMput.DFRWFBRpQ8oAV8s/cTjWFTdbrYEAe', 1, 'local', NULL, 1),
  ('thomas-m', 'THOMAS', 'Mael', '$2y$10$JSWkqC2RN1t7OjSZQxV5i.55ZhhCLlC56pAJMJE8njmKYSI2j0zZu', 1, 'local', NULL, 1);
