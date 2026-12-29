<?php

/** Splits a list into pages of 8 and draws the page links. */
class Paginator
{
    public const PER_PAGE = 8;

    public $page;
    public $pages;
    public $total;
    private $param;

    public function __construct(int $total, string $param = "page")
    {
        $this->total = $total;
        $this->param = $param;
        $this->pages = max(1, (int)ceil($total / self::PER_PAGE));
        $requested = filter_var($_GET[$param] ?? 1, FILTER_VALIDATE_INT);
        $this->page = min(max(1, (int)$requested), $this->pages);
    }

    /** The items shown on the current page. */
    public function slice(array $items): array
    {
        return array_slice($items, ($this->page - 1) * self::PER_PAGE, self::PER_PAGE);
    }

    private function url(int $page, string $anchor): string
    {
        $query = array_filter($_GET, "is_scalar");
        $query[$this->param] = $page;
        return "index.php?" . http_build_query($query) . ($anchor !== "" ? "#" . $anchor : "");
    }

    public function links(string $anchor = ""): string
    {
        if ($this->pages < 2) {
            return "";
        }
        $link = function (int $page, string $label) use ($anchor): string {
            return '<a href="' . htmlspecialchars($this->url($page, $anchor), ENT_QUOTES, "UTF-8") . '">' . $label . "</a>";
        };
        $html = '<nav class="pagination" aria-label="Pages">';
        if ($this->page > 1) {
            $html .= $link($this->page - 1, "← Previous");
        }
        $html .= "<span><span>Page</span> " . $this->page . " / " . $this->pages . "</span>";
        if ($this->page < $this->pages) {
            $html .= $link($this->page + 1, "Next →");
        }
        return $html . "</nav>";
    }

    /** Address of an action that keeps the page numbers, for forms and redirects. */
    public static function keep(string $action): string
    {
        $query = ["action" => $action];
        foreach (["page", "epage"] as $key) {
            $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
            if ($value > 1) {
                $query[$key] = $value;
            }
        }
        return "index.php?" . http_build_query($query);
    }
}
