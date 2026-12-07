<?php
// «entity» Necenzūrinis žodis
class NecenzurinisZodis {
    public static function visi(): array {
        return db()->query('SELECT * FROM necenzurinis_zodis')->fetchAll();
    }
}
