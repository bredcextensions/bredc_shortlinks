CREATE TABLE IF NOT EXISTS `#__bredcshortlinks_articles` (
  article_id INT UNSIGNED NOT NULL,
  link_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (article_id, link_id),
  INDEX link_articles (link_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
