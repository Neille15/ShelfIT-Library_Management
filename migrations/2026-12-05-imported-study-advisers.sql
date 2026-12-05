UPDATE studies
SET adviser = 'not included'
WHERE record_kind = 'study'
  AND catalog_import_key IS NOT NULL
  AND TRIM(adviser) = '';
