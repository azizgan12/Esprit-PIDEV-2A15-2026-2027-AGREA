<?php

/**
 * Pure statistics over tree records (no database access), so it is easy to test.
 * Each input row: farm_tree_id, farm_id, tree_type, quantity, area_size, planting_year,
 *                 farm_name, location, latitude, longitude, owner_name
 */
class TreeStats
{
    private const GOVERNORATES = [
        "ariana" => "Ariana", "beja" => "Béja", "ben arous" => "Ben Arous", "bizerte" => "Bizerte",
        "gabes" => "Gabès", "gafsa" => "Gafsa", "jendouba" => "Jendouba", "kairouan" => "Kairouan",
        "kasserine" => "Kasserine", "kebili" => "Kébili", "kef" => "Kef", "mahdia" => "Mahdia",
        "manouba" => "Manouba", "medenine" => "Médenine", "monastir" => "Monastir", "nabeul" => "Nabeul",
        "sfax" => "Sfax", "sidi bouzid" => "Sidi Bouzid", "siliana" => "Siliana", "sousse" => "Sousse",
        "tataouine" => "Tataouine", "tozeur" => "Tozeur", "tunis" => "Tunis", "zaghouan" => "Zaghouan",
    ];

    private const AGE_BUCKETS = [
        ["label" => "0–2 years (young)", "min" => 0, "max" => 2],
        ["label" => "3–5 years", "min" => 3, "max" => 5],
        ["label" => "6–10 years", "min" => 6, "max" => 10],
        ["label" => "11–20 years", "min" => 11, "max" => 20],
        ["label" => "21–50 years", "min" => 21, "max" => 50],
        ["label" => "50+ years (old)", "min" => 51, "max" => PHP_INT_MAX],
    ];

    private static function norm(string $text): string
    {
        $text = mb_strtolower(trim($text), "UTF-8");
        $text = strtr($text, ["é" => "e", "è" => "e", "ê" => "e", "ë" => "e", "à" => "a", "â" => "a", "ä" => "a",
            "î" => "i", "ï" => "i", "ô" => "o", "ö" => "o", "ù" => "u", "û" => "u", "ü" => "u", "ç" => "c", "-" => " ", "'" => " ", "’" => " "]);
        return trim(preg_replace("/\s+/", " ", $text));
    }

    private static function titleCase(string $text): string
    {
        return mb_convert_case(trim($text), MB_CASE_TITLE, "UTF-8");
    }

    /** Best guess of the state / governorate from a free-text or map-generated location. */
    public static function region(string $location): string
    {
        $location = trim($location);
        if ($location === "") return "Unspecified";
        if (preg_match('/^[\s\d.,;+\-]+$/', $location)) return "Unspecified (coordinates only)";

        $parts = array_values(array_filter(array_map("trim", explode(",", $location)), "strlen"));
        $normParts = array_map([self::class, "norm"], $parts);

        // 1. A part explicitly labelled as a state-level area ("Gouvernorat Sfax", "Sfax Governorate"...)
        foreach ($normParts as $i => $np) {
            if (preg_match('/^(?:state of|province of|region of|governorate of|gouvernorat de|gouvernorat|governorate|province|state|region|wilaya|departement|county)\s+(.+)$/u', $np, $m)
                || preg_match('/^(.+?)\s+(?:governorate|gouvernorat|province|state|region|county)$/u', $np, $m)) {
                $name = trim($m[1]);
                return self::GOVERNORATES[$name] ?? self::titleCase($name);
            }
        }

        // 2. Any part that is a known Tunisian governorate (the later part is the more general one)
        for ($i = count($normParts) - 1; $i >= 0; $i--) {
            if (isset(self::GOVERNORATES[$normParts[$i]])) return self::GOVERNORATES[$normParts[$i]];
        }
        $text = self::norm($location);
        $best = null; $bestPos = -1;
        foreach (self::GOVERNORATES as $key => $display) {
            if (preg_match('/(?<![a-z])' . preg_quote($key, "/") . '(?![a-z])/u', $text, $m, PREG_OFFSET_CAPTURE) && $m[0][1] >= $bestPos) {
                $best = $display; $bestPos = $m[0][1];
            }
        }
        if ($best !== null) return $best;

        // 3. Fallback: drop the country (last) and postcodes, keep the most general remaining part
        if (count($parts) >= 3) {
            array_pop($parts);
            $parts = array_values(array_filter($parts, static fn($p) => !preg_match('/^[\d\s\-]+$/', $p)));
            if ($parts) return self::titleCase(end($parts));
        }
        return self::titleCase($parts[0] ?? $location);
    }

    public static function build(array $rows, int $currentYear, int $totalFarms = 0): array
    {
        $types = $regions = $locations = $years = $farms = [];
        $buckets = array_map(static fn($b) => $b + ["trees" => 0, "records" => 0], self::AGE_BUCKETS);
        $t = ["records" => 0, "trees" => 0, "area" => 0.0, "ageWeighted" => 0, "minYear" => null, "maxYear" => null];
        $typeSet = $farmSet = $ownerSet = [];

        foreach ($rows as $r) {
            $qty = max(0, (int)$r["quantity"]);
            $area = (float)$r["area_size"];
            $year = (int)$r["planting_year"];
            $age = max(0, $currentYear - $year);
            $typeKey = self::norm((string)$r["tree_type"]);
            $typeLabel = self::titleCase((string)$r["tree_type"]);
            $region = self::region((string)$r["location"]);
            $locKey = self::norm((string)$r["location"]);
            $fid = (int)$r["farm_id"];

            $t["records"]++; $t["trees"] += $qty; $t["area"] += $area; $t["ageWeighted"] += $age * $qty;
            $t["minYear"] = $t["minYear"] === null ? $year : min($t["minYear"], $year);
            $t["maxYear"] = $t["maxYear"] === null ? $year : max($t["maxYear"], $year);
            $typeSet[$typeKey] = true; $farmSet[$fid] = true;
            if (!empty($r["owner_name"])) $ownerSet[$r["owner_name"]] = true;

            // by type
            $types[$typeKey] ??= ["label" => $typeLabel, "farms" => [], "records" => 0, "trees" => 0, "area" => 0.0, "ageWeighted" => 0, "minYear" => $year, "maxYear" => $year, "regions" => []];
            $x = &$types[$typeKey];
            $x["farms"][$fid] = true; $x["records"]++; $x["trees"] += $qty; $x["area"] += $area; $x["ageWeighted"] += $age * $qty;
            $x["minYear"] = min($x["minYear"], $year); $x["maxYear"] = max($x["maxYear"], $year); $x["regions"][$region] = true;
            unset($x);

            // by region (state / governorate)
            $regions[$region] ??= ["label" => $region, "farms" => [], "locations" => [], "types" => [], "records" => 0, "trees" => 0, "area" => 0.0, "ageWeighted" => 0];
            $x = &$regions[$region];
            $x["farms"][$fid] = true; $x["locations"][$locKey] = trim((string)$r["location"]); $x["types"][$typeKey] = true;
            $x["records"]++; $x["trees"] += $qty; $x["area"] += $area; $x["ageWeighted"] += $age * $qty;
            unset($x);

            // by exact location text
            $locations[$locKey] ??= ["label" => trim((string)$r["location"]) ?: "Unspecified", "region" => $region, "farms" => [], "trees" => 0];
            $locations[$locKey]["farms"][$fid] = true; $locations[$locKey]["trees"] += $qty;

            // by planting year
            $years[$year] ??= ["year" => $year, "trees" => 0, "records" => 0];
            $years[$year]["trees"] += $qty; $years[$year]["records"]++;

            // age buckets
            foreach ($buckets as &$b) {
                if ($age >= $b["min"] && $age <= $b["max"]) { $b["trees"] += $qty; $b["records"]++; break; }
            }
            unset($b);

            // by farm
            $farms[$fid] ??= ["farm_id" => $fid, "user_id" => (int)($r["user_id"] ?? 0), "name" => (string)$r["farm_name"], "owner" => (string)($r["owner_name"] ?? ""), "location" => (string)$r["location"],
                "region" => $region, "lat" => $r["latitude"] ?? null, "lng" => $r["longitude"] ?? null, "types" => [], "records" => 0, "trees" => 0, "area" => 0.0, "ageWeighted" => 0];
            $x = &$farms[$fid];
            $x["types"][$typeKey] = true; $x["records"]++; $x["trees"] += $qty; $x["area"] += $area; $x["ageWeighted"] += $age * $qty;
            unset($x);
        }

        $avg = static fn(int $w, int $n): float => $n > 0 ? $w / $n : 0.0;
        $finish = static function (array $list) use ($avg): array {
            foreach ($list as &$e) {
                $e["farmCount"] = isset($e["farms"]) && is_array($e["farms"]) ? count($e["farms"]) : null;
                $e["typeCount"] = isset($e["types"]) && is_array($e["types"]) ? count($e["types"]) : null;
                $e["avgAge"] = $avg($e["ageWeighted"] ?? 0, $e["trees"]);
                $e["density"] = ($e["area"] ?? 0) > 0 ? $e["trees"] / $e["area"] : 0;
            }
            unset($e);
            uasort($list, static fn($a, $b) => [$b["trees"], $a["label"] ?? $a["name"] ?? ""] <=> [$a["trees"], $b["label"] ?? $b["name"] ?? ""]);
            return array_values($list);
        };

        $regionList = $finish($regions);
        foreach ($regionList as &$r) { $r["locationCount"] = count($r["locations"]); $r["repeated"] = $r["farmCount"] > 1; }
        unset($r);

        $locationList = [];
        foreach ($locations as $l) { $l["farmCount"] = count($l["farms"]); $locationList[] = $l; }
        usort($locationList, static fn($a, $b) => [$b["farmCount"], $b["trees"]] <=> [$a["farmCount"], $a["trees"]]);

        ksort($years);
        $farmList = $finish($farms);

        $t["types"] = count($typeSet);
        $t["farms"] = count($farmSet);
        $t["owners"] = count($ownerSet);
        $t["avgAge"] = $avg($t["ageWeighted"], $t["trees"]);
        $t["oldestAge"] = $t["minYear"] !== null ? max(0, $currentYear - $t["minYear"]) : 0;
        $t["density"] = $t["area"] > 0 ? $t["trees"] / $t["area"] : 0;
        $t["totalFarms"] = max($totalFarms, $t["farms"]);
        $t["farmsWithoutTrees"] = max(0, $totalFarms - $t["farms"]);
        $t["regions"] = count($regionList);
        $t["repeatedRegions"] = count(array_filter($regionList, static fn($r) => $r["repeated"]));

        return [
            "totals" => $t,
            "types" => $finish($types),
            "regions" => $regionList,
            "repeatedLocations" => array_values(array_filter($locationList, static fn($l) => $l["farmCount"] > 1)),
            "ageBuckets" => $buckets,
            "years" => array_values($years),
            "farms" => $farmList,
            "currentYear" => $currentYear,
        ];
    }
}
