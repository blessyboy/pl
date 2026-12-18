-- Run once against an existing Property Library database.
-- Keep media records when a property is removed so library uploads remain available.
ALTER TABLE property_media DROP FOREIGN KEY fk_property_media_property;
ALTER TABLE property_media MODIFY property_id BIGINT UNSIGNED NULL;
ALTER TABLE property_media
    ADD CONSTRAINT fk_property_media_property
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL;
