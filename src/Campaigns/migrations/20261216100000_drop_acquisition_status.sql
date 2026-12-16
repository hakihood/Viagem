-- The stav výkupu is gone. Databases that ran its migration still have the tables.
DROP TABLE IF EXISTS acquisition_status_change;
DROP TABLE IF EXISTS acquisition_status;
