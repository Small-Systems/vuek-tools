<?php

namespace SmallSystems\Vuek;

class VuekTools {
    protected static \SmallSystems\Vuek\VuekTools $instance;
    protected static array $site;

    /**
     * Generates HTML menu from site menu structure
     */
    public function generateMenu(int $depth = 4): string {
        $menus = site()->menu()->toStructure();

        if ($menus->isEmpty()) {
            return '';
        }

        $html = str_repeat(' ', $depth) . '<nav>' . PHP_EOL;

        foreach ($menus as $menu) {
            $menuItems = $menu->menuItems()->toStructure();

            if ($menuItems->isEmpty()) {
                continue;
            }

            $html .= str_repeat(' ', $depth * 3) . '<ul>' . PHP_EOL;

            // Helpers to keep the rendering logic DRY
            $resolveSubMenu = function ($item, $parentPage): array {
                $subField = $item->subMenu();
                $items = [];
                $struct = $subField->toStructure();
                if ($struct->isNotEmpty()) {
                    foreach ($struct as $subItem) {
                        $isExternal = $subItem->isExternal()->toBool();
                        if ($isExternal) {
                            $url = $subItem->externalLink()->value();
                            $text = $subItem->text()->value();
                        } else {
                            $pages = $subItem->mainMenu()->toPages();
                            if ($pages->isEmpty()) {
                                continue;
                            }
                            $subPage = $pages->first();
                            if ($subPage->isDraft()) {
                                continue;
                            }
                            $url = $subPage->url();
                            $text = $subItem->text()->isNotEmpty() ? $subItem->text()->value() : $subPage->title()->value();
                        }
                        $items[] = [$url, $text, $isExternal];
                    }
                    return $items;
                }
                $pages = $subField->toPages();
                if ($pages->isNotEmpty()) {
                    foreach ($pages as $subPage) {
                        if ($subPage->isDraft()) {
                            continue;
                        }
                        $items[] = [$subPage->url(), $subPage->title()->value(), false];
                    }
                    return $items;
                }
                foreach ($parentPage->children() as $child) {
                    if ($child->isDraft()) {
                        continue;
                    }
                    $items[] = [$child->url(), $child->title()->value(), false];
                }
                return $items;
            };

            $renderItems = function (array $items, int $itemDepth) use (&$html, $depth): void {
                foreach ($items as $tuple) {
                    [$url, $text, $isExternal] = $tuple;
                    $html .= str_repeat(' ', $itemDepth) . '<li>' . PHP_EOL;
                    if ($isExternal) {
                        $html .= str_repeat(' ', $itemDepth + $depth * 1) . '<a href="' . $url . '" target="_blank">' . htmlspecialchars($text) . '</a>' . PHP_EOL;
                    } else {
                        $html .= str_repeat(' ', $itemDepth + $depth * 1) . '<a href="' . $url . '">' . htmlspecialchars($text) . '</a>' . PHP_EOL;
                    }
                    $html .= str_repeat(' ', $itemDepth) . '</li>' . PHP_EOL;
                }
            };

            foreach ($menuItems as $item) {
                $isExternal = $item->isExternal()->toBool();
                $url = '';
                $text = '';

                if ($isExternal) {
                    $url = $item->externalLink()->value();
                    $text = $item->text()->value();
                } else {
                    $mainMenuPages = $item->mainMenu()->toPages();
                    if ($mainMenuPages->isEmpty()) {
                        continue;
                    }
                    $page = $mainMenuPages->first();
                    if ($page->isDraft()) {
                        // Skip internal menu items that are drafts
                        continue;
                    }
                    $url = $page->url();
                    $text = $item->text()->isNotEmpty()
                        ? $item->text()->value()
                        : $page->title()->value();
                }

                $hasSubmenu = $item->hasSubmenu()->toBool();
                $excludeParent = $item->excludeParent()->toBool();

                // If hasSubmenu and excludeParent is true, output children directly without parent link
                if ($hasSubmenu && $excludeParent && !$isExternal) {
                    $items = $resolveSubMenu($item, $page ?? null);
                    $renderItems($items, $depth * 4);
                } else {
                    // Main menu item with optional submenu
                    $html .= str_repeat(' ', $depth * 4) . '<li>' . PHP_EOL;
                    if ($isExternal) {
                        $html .= str_repeat(' ', $depth * 5) . '<a href="' . $url . '" target="_blank">' . htmlspecialchars($text) . '</a>' . PHP_EOL;
                    } else {
                        $html .= str_repeat(' ', $depth * 5) . '<a href="' . $url . '">' . htmlspecialchars($text) . '</a>' . PHP_EOL;
                    }

                    // Handle submenu (without excludeParent and only for internal links)
                    if ($hasSubmenu && !$isExternal) {
                        $items = $resolveSubMenu($item, $page ?? null);
                        if (!empty($items)) {
                            $html .= str_repeat(' ', $depth * 5) . '<ul>' . PHP_EOL;
                            $renderItems($items, $depth * 6);
                            $html .= str_repeat(' ', $depth * 5) . '</ul>' . PHP_EOL;
                        }
                    }

                    $html .= str_repeat(' ', $depth * 4) . '</li>' . PHP_EOL;
                }
            }

            $html .= str_repeat(' ', $depth * 3) . '</ul>' . PHP_EOL;
        }

        $html .= str_repeat(' ', $depth * 2) . '</nav>';

        return $html;
    }

    /**
     * Generates menu data as PHP object/array from site menu structure
     */
    public function generateMenuData(): array {
        $menus = site()->menu()->toStructure();

        if ($menus->isEmpty()) {
            return [];
        }

        $menuData = [];

        foreach ($menus as $menu) {
            $menuItems = $menu->menuItems()->toStructure();

            if ($menuItems->isEmpty()) {
                continue;
            }

            $menuName = $menu->name()->value();
            $menuData[$menuName] = $this->processMenuItems($menuItems);
        }

        return $menuData;
    }

    /**
     * Processes menu items and returns structured array
     */
    private function processMenuItems($menuItems): array {
        $menuArray = [];

        foreach ($menuItems as $item) {
            $menuItemData = $this->resolveMenuItem($item);

            if ($menuItemData === null) {
                continue;
            }

            [$url, $text, $isExternal, $page] = $menuItemData;
            $hasSubmenu = $item->hasSubmenu()->toBool();
            $excludeParent = $item->excludeParent()->toBool();

            // If hasSubmenu and excludeParent is true, output children directly without parent link
            if ($hasSubmenu && $excludeParent && !$isExternal) {
                $subItems = $this->resolveSubMenu($item, $page);
                $menuArray = array_merge($menuArray, $subItems);
            } else {
                // Main menu item with optional submenu
                $menuItem = [
                    'url' => $url,
                    'text' => $text,
                    'isExternal' => $isExternal
                ];

                // Handle submenu (without excludeParent and only for internal links)
                if ($hasSubmenu && !$isExternal) {
                    $subItems = $this->resolveSubMenu($item, $page);
                    if (!empty($subItems)) {
                        $menuItem['submenu'] = $subItems;
                    }
                }

                $menuArray[] = $menuItem;
            }
        }

        return $menuArray;
    }

    /**
     * Resolves a single menu item and returns its data
     */
    private function resolveMenuItem($item): ?array {
        $isExternal = $item->isExternal()->toBool();

        if ($isExternal) {
            return [
                $item->externalLink()->value(),
                $item->text()->value(),
                true,
                null
            ];
        }

        $mainMenuPages = $item->mainMenu()->toPages();
        if ($mainMenuPages->isEmpty()) {
            return null;
        }

        $page = $mainMenuPages->first();
        if ($page->isDraft()) {
            return null;
        }

        $url = $page->slug();
        $text = $item->text()->isNotEmpty()
            ? $item->text()->value()
            : $page->title()->value();

        return [$url, $text, false, $page];
    }

    /**
     * Resolves submenu items from various sources
     */
    private function resolveSubMenu($item, $parentPage): array {
        $subField = $item->subMenu();
        $items = [];

        // Try structure first
        $struct = $subField->toStructure();
        if ($struct->isNotEmpty()) {
            foreach ($struct as $subItem) {
                $subItemData = $this->resolveMenuItem($subItem);
                if ($subItemData !== null) {
                    [$url, $text, $isExternal] = $subItemData;
                    $items[] = [
                        'url' => $url,
                        'text' => $text,
                        'isExternal' => $isExternal
                    ];
                }
            }
            return $items;
        }

        // Try pages field
        $pages = $subField->toPages();
        if ($pages->isNotEmpty()) {
            foreach ($pages as $subPage) {
                if (!$subPage->isDraft()) {
                    $items[] = [
                        'url' => $subPage->uri(),
                        'text' => $subPage->title()->value(),
                        'isExternal' => false
                    ];
                }
            }
            return $items;
        }

        // Fall back to parent page children
        if ($parentPage) {
            foreach ($parentPage->children() as $child) {
                if (!$child->isDraft()) {
                    $items[] = [
                        'url' => $child->uri(),
                        'text' => $child->title()->value(),
                        'isExternal' => false
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * Gets the instance via lazy initialization
     */
    public static function instance(): \SmallSystems\Vuek\VuekTools {
        return static::$instance ??= new static();
    }
}
