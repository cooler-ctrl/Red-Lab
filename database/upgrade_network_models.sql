USE redlab;
ALTER TABLE devices MODIFY type ENUM('router','switch','pc','server','firewall','laptop','accesspoint') NOT NULL;
