<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$repository=(string)file_get_contents($root.'/app/Models/CharacterRepository.php');
$controller=(string)file_get_contents($root.'/app/Controllers/HomeController.php');
$adminController=(string)file_get_contents($root.'/app/Controllers/AdminController.php');
$rankingController=(string)file_get_contents($root.'/app/Controllers/PublicPageController.php');
$home=(string)file_get_contents($root.'/app/Views/home/index.php');
$contentList=(string)file_get_contents($root.'/app/Views/content/list.php');
$siteCss=(string)file_get_contents($root.'/assets/css/site.css');
$siteJs=(string)file_get_contents($root.'/assets/js/site.js');
$jsonCache=(string)file_get_contents($root.'/app/Core/JsonCache.php');
$layout=(string)file_get_contents($root.'/app/Views/layouts/main.php');
$userMenuStart=strpos($layout,'<div class="user-menu-dropdown">');
$userMenuGuestStart=$userMenuStart===false?false:strpos($layout,'<?php else: ?>',$userMenuStart);
$userMenuGuestEnd=$userMenuGuestStart===false?false:strpos($layout,'<?php endif; ?>',$userMenuGuestStart);
$yanielMailLinkPosition=strpos($layout,'href="/correo/"');
$ranking=(string)file_get_contents($root.'/app/Views/ranking/index.php');
$pvpView=(string)file_get_contents($root.'/app/Views/pvp/index.php');
$css=(string)file_get_contents($root.'/assets/css/home-dashboard.css');
$checks=[
 'all_wotlk_classes_in_population_stats'=>str_contains($repository,'[1,2,3,4,5,6,7,8,9,11]'),
 'class_population_returns_percentages'=>str_contains($repository,"'percentage'=>")&&str_contains($controller,'classStats')===false&&str_contains($home,'home-class-track')===false,
 'newest_characters_include_creation_date'=>str_contains($repository,'creation_date')&&str_contains($home,'Creado el'),
 'guilds_include_leader_and_faction_composition'=>str_contains($repository,'leader_name')&&str_contains($repository,'alliance_members')&&str_contains($home,'home-guild-card')===false,
 'all_three_arena_brackets_loaded'=>str_contains($rankingController,'topArenaBracket($slot,10)')&&str_contains($rankingController,'topArenaTeams($bracket,5)')&&str_contains($pvpView,'Mejores jugadores')&&str_contains($pvpView,'Top equipos'),
 'individual_arena_rankings_use_wotlk_slots'=>str_contains($repository,"'arena2' => 0")&&str_contains($repository,"'arena3' => 1")&&str_contains($repository,"'arena5' => 2"),
 'arena_teams_include_season_and_week_stats'=>str_contains($repository,'seasonGames')&&str_contains($repository,'weekGames')&&str_contains($pvpView,'Temporada:'),
 'historical_mmr_only_shown_when_core_has_column'=>str_contains($repository, " : 'NULL'") && !str_contains($repository,'personalRating AS maxMMR'),
 'pvp_kills_have_dedicated_summary_and_top'=>str_contains($repository,'SUM(totalKills)')&&str_contains($rankingController,"rankings('pvp',10)")&&str_contains($pvpView,'Más bajas JcJ')&&!str_contains($controller,"rankings('pvp'"),
 'dedicated_pvp_page_has_route_menu_and_legacy_redirects'=>str_contains((string)file_get_contents($root.'/index.php'),"\$router->get('/pvp'")&&str_contains($layout,'href="/pvp"')&&str_contains($rankingController,"['pvp','arena2','arena3','arena5']")&&str_contains($rankingController,"Http::redirect('/pvp', 302)")&&str_contains($pvpView,'PvP y JcJ'),
 'dashboard_css_loaded_and_responsive'=>str_contains($controller,'home-dashboard.css')&&str_contains($css,'@media(max-width:760px)'),
 'homepage_public_data_uses_a_short_shared_cache'=>str_contains($controller,'JsonCache::remember')&&str_contains($controller,'homepage-v1-es')&&str_contains($controller,"'news' => array_slice($news, 0, 3)")&&str_contains($jsonCache,'flock')&&str_contains($jsonCache,'tempnam')&&str_contains($jsonCache,'rename($temporaryPath, $path)'),
 'homepage_news_support_local_feature_images'=>str_contains($home,'home-news-grid')&&str_contains($home,'uploads/noticias/')&&str_contains($home,'home-news-image')&&str_contains($css,'home-news-card'),
 'homepage_no_longer_loads_secondary_rankings_guilds_or_class_stats'=>!str_contains($home,'Mayor nivel')&&!str_contains($home,'Top hermandades')&&!str_contains($home,'Clases más jugadas')&&!str_contains($controller,'guildTop(')&&!str_contains($controller,'classStats(')&&!str_contains($controller,'topArenaBracket('),
 'homepage_keeps_cinematic_hero_news_factions_and_recent_characters'=>str_contains($home,'home-hero')&&str_contains($home,'home-news-section')&&str_contains($home,'home-newest-section')&&str_contains($home,'Alianza')&&str_contains($home,'Horda')&&!str_contains($home,'home-pvp-section')&&!str_contains($home,'home-level-table')&&!str_contains($home,'home-community-grid')&&str_contains($css,'.home-news-section'),
 'homepage_primary_navigation_replaces_duplicate_shortcuts'=>str_contains($layout,'href="/armeria"')&&str_contains($layout,'href="/calculador-talentos"')&&str_contains($layout,'href="/guias"')&&str_contains($layout,'href="/mapa"')&&!str_contains($home,'Descubrir todas las guías'),
 'yaniel_mail_is_one_guest_profile_menu_button_only'=>substr_count($layout,'href="/correo/"')===1&&$userMenuGuestStart!==false&&$userMenuGuestEnd!==false&&$yanielMailLinkPosition!==false&&$yanielMailLinkPosition>$userMenuGuestStart&&$yanielMailLinkPosition<$userMenuGuestEnd&&$yanielMailLinkPosition>strpos($layout,'data-open-auth="register"')&&!str_contains($home,'href="/correo/"')&&!str_contains($layout,'href="/correo/register.php"'),
 'news_image_upload_is_managed_by_admin'=>str_contains($home,'newsImageExists')&&str_contains($adminController,'NewsImageUploadService'),
 'homepage_news_uses_compact_blizzcms_style_horizontal_thumbnails'=>str_contains($css,'grid-template-columns:minmax(210px,30%) minmax(0,1fr)')&&str_contains($css,'aspect-ratio:2/1')&&str_contains($css,'.home-news-card.is-featured{grid-column:auto}'),
 'public_news_uses_compact_left_thumbnails'=>str_contains($contentList,'has-feature-image')&&str_contains($siteCss,'.public-content-card.has-feature-image')&&str_contains($siteCss,'max-height:190px'),
 'realm_status_tracks_factions_peaks_and_bot_exclusions'=>str_contains($controller,'RealmStatusService')&&str_contains($controller,'GAME_BOT_ACCOUNT_IDS')&&str_contains($repository,'account NOT IN')&&str_contains($home,'REALM STATUS')&&str_contains($home,'Alliance ')&&str_contains($home,'24-hour peak')&&str_contains($home,'All-time peak')&&str_contains($home,'Player counts show real players only, not bots.')&&str_contains($home,'realm-status-bar-alliance'),
 'realm_status_zero_population_keeps_even_faction_bar'=>str_contains((string)file_get_contents($root.'/app/Services/RealmStatusService.php'),'$sum > 0 ? ($alliance / $sum) * 100 : 50.0'),
 'homepage_server_uptime_is_single_and_highlighted'=>substr_count($home,'data-server-uptime=')===1&&str_contains($css,'.home-page .home-server-uptime')&&str_contains($css,'.home-server-uptime-display')&&str_contains($css,'.home-server-uptime-symbol'),
 'server_uptime_shows_and_updates_all_four_time_units'=>str_contains($home,'data-uptime-days')&&str_contains($home,'data-uptime-hours')&&str_contains($home,'data-uptime-minutes')&&str_contains($home,'data-uptime-seconds')&&str_contains($siteJs,"querySelectorAll('[data-server-uptime]')"),
 'guest_profile_menu_offers_login_and_registration'=>str_contains($layout,'data-open-auth="login"')&&str_contains($layout,'data-open-auth="register"')&&str_contains($layout,"class=\"user-menu\""),
 'login_and_registration_forms_live_in_global_dialog'=>str_contains($layout,'id="account-auth-dialog"')&&str_contains($layout,'id="login"')&&str_contains($layout,'id="register"')&&str_contains($layout,'Csrf::field()'),
 'homepage_no_longer_embeds_login_or_registration_forms'=>!str_contains($home,'action="/login"')&&!str_contains($home,'action="/register"')&&!str_contains($home,'auth-card'),
 'connected_home_has_only_one_account_shortcut'=>substr_count($home,'href="/cuenta"')===1&&!str_contains($home,'Abrir mi cuenta'),

];
$checks['homepage_only_queries_data_that_stays_on_the_landing_page']=str_contains($controller,'factionCounts(')&&str_contains($controller,'newest(')&&!str_contains($controller,'guildTop(')&&!str_contains($controller,'classStats(')&&!str_contains($controller,'pvpSummary(')&&!str_contains($controller,'topArenaBracket(')&&!str_contains($controller,"rankings('pvp'");
$failed=array_keys(array_filter($checks,static fn(bool $passed):bool=>!$passed));
foreach($checks as $name=>$passed)echo($passed?'[OK] ':'[FAIL] ').$name.PHP_EOL;
if($failed!==[]){echo'Failed checks: '.implode(', ',$failed).PHP_EOL;exit(1);}
echo"OK: homepage dashboard and PvP ranking checks passed.".PHP_EOL;
