<?php
// «entity» Necenzūrinis žodis (+ Pazeidimo_lygiai)
class NecenzurinisZodis {
    public static function visi(): array {
        return db()->query('SELECT z.id_Necenzurinis_zodis AS id_necenzurinis_zodis, z.Zodis AS zodis, z.Saknis AS saknis, l.name AS pazeidimo_lygis
            FROM `Necenzurinis_zodis` z JOIN `Pazeidimo_lygiai` l ON l.id_Pazeidimo_lygiai = z.Pazeidimo_lygis')->fetchAll();
    }
}
