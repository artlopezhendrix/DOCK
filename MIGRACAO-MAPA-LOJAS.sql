-- Execute uma única vez no phpMyAdmin, selecionando o banco dock.
ALTER TABLE stores
  ADD COLUMN latitude DECIMAL(10,7) NULL AFTER specialties,
  ADD COLUMN longitude DECIMAL(10,7) NULL AFTER latitude;
