/**
 * ხელობა: საიტი მარკეტის გარშემო.
 *
 * - მარკეტის ზოლი (კატეგორიები და კალათა) ყველა გვერდის თავში
 * - ზედა ღილაკი: „შედი მარკეტში“ (ხელოსნების გვერდებზე რჩება „განაცხადი უფასოდ“)
 * - მთავარი გვერდის ბლოკები: [xh_hero] [xh_products] [xh_guides] [xh_faq]
 * - სტატიებში: პროდუქტის ბარათი შუაში და მარკეტის ბლოკი ბოლოში
 * ფასი, მარაგი და ფერები ყველგან პროდუქტებიდან მოდის.
 * გამორთვისას საიტი ძველ მდგომარეობას უბრუნდება, გარდა მენიუსი და მთავარი გვერდის ტექსტისა.
 */
if ( ! class_exists( 'XM_Site' ) ) {
	class XM_Site {
		const HOME = 163;
		/* ხელოსნების გვერდები: ხელოსნის მოძიება, TOP ხელოსნები */
		public static $pro = array( 118, 353 );

		public static function init() {
			add_action( 'kadence_after_header', array( __CLASS__, 'nav' ) );
			add_action( 'wp_head', array( __CLASS__, 'css' ), 98 );
			add_filter( 'the_content', array( __CLASS__, 'inline' ), 30 );
			add_action( 'kadence_before_footer', array( __CLASS__, 'band' ) );
			add_action( 'kadence_before_footer', array( __CLASS__, 'shop_more' ) );
			add_action( 'kadence_before_footer', array( __CLASS__, 'foot' ), 90 );
			add_action( 'wp_footer', array( __CLASS__, 'calc' ), 5 );
			add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'term_text' ), 60 );
			add_filter( 'theme_mod_footer_html_content', function ( $v ) { return is_string( $v ) ? preg_replace( '/(©\s*)20\d\d/u', '${1}' . wp_date( 'Y' ), $v ) : $v; } );
			add_filter( 'theme_mod_header_button_label', function ( $v ) { return XM_Site::craft() ? $v : ( XM_Site::store() ? 'მოგვწერეთ' : 'შედი მარკეტში' ); } );
			add_filter( 'theme_mod_header_button_link', function ( $v ) { return XM_Site::craft() ? $v : ( XM_Site::store() ? 'https://wa.me/' . XM_Market::WA : home_url( '/market/' ) ); } );
			add_filter( 'theme_mod_header_button_target', function ( $v ) { return XM_Site::craft() ? $v : XM_Site::store(); } );
			add_filter( 'theme_mod_mobile_button_label', function ( $v ) { return XM_Site::craft() ? $v : ( XM_Site::store() ? 'მოგვწერეთ' : 'შედი მარკეტში' ); } );
			add_filter( 'theme_mod_mobile_button_link', function ( $v ) { return XM_Site::craft() ? $v : ( XM_Site::store() ? 'https://wa.me/' . XM_Market::WA : home_url( '/market/' ) ); } );
			add_filter( 'theme_mod_mobile_button_target', function ( $v ) { return XM_Site::craft() ? $v : XM_Site::store(); } );
			foreach ( array( 'hero', 'products', 'guides', 'faq', 'price' ) as $s ) {
				add_shortcode( 'xh_' . $s, array( __CLASS__, 'price' === $s ? 'sc_price' : $s ) );
			}
			add_filter( 'rank_math/json_ld', array( __CLASS__, 'ld' ), 99, 2 );
			foreach ( array( 'woocommerce_update_product', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock' ) as $h ) {
				add_action( $h, array( __CLASS__, 'purge' ), 50 );
			}
		}

		public static function ok() {
			return class_exists( 'XM_Market' ) && class_exists( 'XM_Plus' ) && function_exists( 'wc_get_products' );
		}
		public static function craft() {
			return ! is_admin() && did_action( 'wp' ) && is_page( self::$pro );
		}
		public static function woo() {
			return XM_Market::on();
		}
		public static function store() {
			return ! is_admin() && did_action( 'wp' ) && self::ok() && self::woo();
		}
		/* მარკეტის, კატეგორიის ან პროდუქტის გვერდი (კალათის და შეკვეთის გარეშე) */
		public static function shelf() {
			return self::ok() && ( is_shop() || is_product_taxonomy() || is_product() );
		}
		public static function purge() {
			if ( function_exists( 'wp_cache_post_change' ) ) {
				wp_cache_post_change( self::HOME );
			}
		}

		public static $it = null;
		public static function items() {
			if ( null === self::$it ) {
				self::$it = self::ok() ? XM_Plus::items() : array();
			}
			return self::$it;
		}
		public static function price( $x ) {
			return (float) $x['p']->get_price() > 0 ? $x['pr'] : 'მალე';
		}
		public static function room() {
			if ( ! class_exists( 'XM_Room' ) ) {
				return null;
			}
			$d = XM_Room::dir();
			$v = XM_Room::V;
			return file_exists( $d[0] . "bath-w-$v.webp" ) ? array( $d[1] . "bath-w-$v.webp", $d[1] . "bath-m-$v.webp" ) : null;
		}

		/* ---------- მარკეტის ზოლი ---------- */
		public static function nav() {
			if ( ! self::ok() || self::woo() ) {
				return;
			}
			$m = home_url( '/market/' );
			echo '<div class="xh-nav"><div class="xh-in"><a class="xh-brand" href="' . esc_url( $m ) . '">მარკეტი</a><nav aria-label="მარკეტის კატეგორიები">';
			foreach ( XM_Market::cats() as $t ) {
				echo '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
			}
			echo '<a href="' . esc_url( $m ) . '#xm-room">3D აბაზანა</a></nav><a class="xh-cart" href="' . esc_url( wc_get_cart_url() ) . '">კალათა</a></div></div>';
		}

		/* ---------- მთავარი გვერდი ---------- */
		public static function hero() {
			$r = self::room();
			$m = home_url( '/market/' );
			$o = '<section class="xh-hero"><div class="xh-in"><div class="xh-hero-t"><div><p class="xh-kick">ხელობა მარკეტი, თბილისი</p><h1>სანტექნიკა ონლაინ: ონკანები და შემრევები აბაზანისთვის</h1><p class="xh-sub">დაათვალიერეთ ყოველი მხრიდან, აირჩიეთ ფერი და იყიდეთ WhatsApp-ით. იხდით მაშინ, როცა პროდუქტს მიიღებთ.</p></div><div class="xh-cta"><a class="xh-btn" href="' . esc_url( $m ) . '">შედი მარკეტში</a><a class="xh-btn xh-ghost" href="#xh-list">ფასები</a></div></div>';
			if ( $r ) {
				$by = array();
				foreach ( self::items() as $x ) {
					$by[ $x['p']->get_sku() ] = $x;
				}
				$h = '';
				foreach ( XM_Room::$map as $sku => $q ) {
					if ( isset( $by[ $sku ] ) ) {
						$x  = $by[ $sku ];
						$h .= '<a class="xh-hs" href="' . esc_url( $x['u'] ) . '" aria-label="' . esc_attr( $x['n'] . ', ' . self::price( $x ) ) . '" style="--x:' . (float) $q[2] . '%;--y:' . (float) $q[3] . '%;--mx:' . (float) $q[4] . '%;--my:' . (float) $q[5] . '%"><i></i><span><em>' . esc_html( $q[1] ) . '</em><b>' . esc_html( self::price( $x ) ) . '</b></span></a>';
					}
				}
				$o .= '<div class="xh-stage"><a class="xh-pic" href="' . esc_url( $m ) . '#xm-room" aria-label="3D აბაზანის გახსნა მარკეტში"><picture><source media="(max-width:760px)" srcset="' . esc_url( $r[1] ) . '" width="900" height="961"><img src="' . esc_url( $r[0] ) . '" width="1600" height="762" alt="აბაზანა ხელობა მარკეტის ხელსაბანის შემრევებით: „გედი“ და გამოსაწევი მოდელი" fetchpriority="high" decoding="async" loading="eager"></picture></a>' . $h . '<a class="xh-3d" href="' . esc_url( $m ) . '#xm-room">მოატრიალეთ 3D-ში</a></div>';
			}
			return $o . '</div></section>';
		}

		public static function cards( $src, $max = 9, $not = 0, $btn = true ) {
			$o = '';
			$i = 0;
			foreach ( self::items() as $x ) {
				if ( $x['id'] === $not || $i >= $max ) {
					continue;
				}
				++$i;
				$c = '';
				$q = 0;
				foreach ( $x['c'] as $k ) {
					$q += $k['q'];
					if ( isset( XM_Market::$colors[ $k['s'] ] ) ) {
						$c .= '<i style="background:' . esc_attr( XM_Market::$colors[ $k['s'] ] ) . '" title="' . esc_attr( $k['n'] ) . '"></i>';
					}
				}
				$n  = XM_Market::stock( $x['p'] );
				$o .= '<article class="xh-card"><a class="xh-im" href="' . esc_url( $x['u'] ) . '" tabindex="-1" aria-hidden="true">' . $x['p']->get_image( 'woocommerce_single', array( 'loading' => 'lazy', 'sizes' => '(max-width:600px) 92vw, 400px' ) ) . '</a><div class="xh-cb"><h3><a href="' . esc_url( $x['u'] ) . '">' . esc_html( $x['n'] ) . '</a></h3><p>' . esc_html( $x['d'] ) . '</p><div class="xh-row"><b>' . esc_html( self::price( $x ) ) . '</b><span class="xh-dots" aria-hidden="true">' . $c . '</span></div><small class="' . ( $n > 0 ? '' : 'no' ) . '">' . ( $n > 0 ? 'მარაგშია: ' . (int) $n . ' ცალი' : 'მალე გაყიდვაში' ) . '</small>';
				if ( $btn && class_exists( 'XM_Buy' ) ) {
					$o .= '<div class="xh-bt">' . XM_Buy::btn( $x['p'], $src, $n > 0 ? 'ყიდვა' : 'შემატყობინეთ', 'xm-buy-h' ) . '<a class="xh-more" href="' . esc_url( $x['u'] ) . '">დეტალურად</a></div>';
				}
				$o .= '</div></article>';
			}
			return $o;
		}

		public static function products() {
			return '<section class="xh-sec" id="xh-list"><div class="xh-in"><div class="xh-h"><h2>რა იყიდება ახლა</h2><a href="' . esc_url( home_url( '/market/' ) ) . '">მთელი მარკეტი</a></div><div class="xh-grid">' . self::cards( 'home' ) . '</div><ul class="xh-trust"><li><b>გადახდა მიღებისას</b> ჯერ ნახავთ, მერე იხდით</li><li><b>მარაგი ჩანს</b> ყველა ფერზე, ზუსტი რაოდენობით</li><li><b>კითხვა გაქვთ?</b> WhatsApp-ში გიპასუხებთ</li></ul></div></section>';
		}

		/* ჯერ ყიდვის გზამკვლევები, მერე ბოლო სტატიები */
		public static $first = array( 'rogor-avirchiot-xelsabanis-shemrevi', 'onkanis-shecvla-fasi', 'abazanis-dizaini', 'onkanis-shecvla', 'onkanis-kartriji', 'onkani-wvetavs', 'kutxis-ventili' );
		public static function posts( $n ) {
			$a = get_posts( array( 'post_name__in' => self::$first, 'orderby' => 'post_name__in', 'numberposts' => $n, 'post_status' => 'publish' ) );
			if ( count( $a ) < $n ) {
				$a = array_merge( $a, get_posts( array( 'numberposts' => $n - count( $a ), 'post_status' => 'publish', 'exclude' => wp_list_pluck( $a, 'ID' ) ) ) );
			}
			return $a;
		}
		public static function guides( $n = 6 ) {
			$n = is_numeric( $n ) ? (int) $n : 6;
			$o = '';
			foreach ( self::posts( $n ) as $x ) {
				$o .= '<article class="xh-g"><a href="' . esc_url( get_permalink( $x ) ) . '">' . get_the_post_thumbnail( $x, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ) . '<h3>' . esc_html( get_the_title( $x ) ) . '</h3></a></article>';
			}
			$b = get_option( 'page_for_posts' );
			return '<section class="xh-sec xh-alt"><div class="xh-in"><div class="xh-h"><h2>რჩევები, სანამ იყიდით და დააყენებთ</h2><a href="' . esc_url( get_permalink( $b ) ) . '">ყველა სტატია</a></div><div class="xh-gg">' . $o . '</div></div></section>';
		}
		public static function shop_more() {
			if ( self::shelf() ) {
				echo self::guides( 3 ); // phpcs:ignore
			}
		}
		/* ქვედა ბმულები ყველა გვერდზე */
		public static function foot() {
			if ( ! self::ok() ) {
				return;
			}
			$m  = home_url( '/market/' );
			$li = function ( $u, $t, $x = '' ) {
				return '<li><a href="' . esc_url( $u ) . '"' . $x . '>' . esc_html( $t ) . '</a></li>';
			};
			$a = $li( $m, 'ონკანები და შემრევები' );
			foreach ( XM_Market::cats() as $t ) {
				$a .= $li( get_term_link( $t ), $t->name );
			}
			foreach ( self::items() as $x ) {
				$a .= $li( $x['u'], $x['n'] );
			}
			$b = '';
			foreach ( self::posts( 5 ) as $x ) {
				$b .= $li( get_permalink( $x ), strtok( get_the_title( $x ), ':' ) );
			}
			$c  = $li( get_permalink( 118 ), 'ხელოსნის მოძიება' ) . $li( get_permalink( 353 ), 'TOP ხელოსნები' ) . $li( get_permalink( 346 ), 'რემონტის კალკულატორი' ) . $li( 'https://xeloba.ge/job-request/create', 'განაცხადი უფასოდ' );
			$d  = $li( 'https://wa.me/' . XM_Market::WA, 'WhatsApp', ' target="_blank" rel="noopener"' ) . $li( get_permalink( 116 ), 'კონტაქტი' ) . $li( get_permalink( 64 ), 'ჩვენს შესახებ' );
			echo '<div class="xh-foot"><nav class="xh-in" aria-label="ქვედა ბმულები"><div><strong>მარკეტი</strong><ul>' . $a . '</ul></div><div><strong>რჩევები</strong><ul>' . $b . '</ul></div><div><strong>ხელოსნები</strong><ul>' . $c . '</ul></div><div><strong>დაგვიკავშირდით</strong><ul>' . $d . '</ul></div></nav></div>'; // phpcs:ignore
		}
		/* კატეგორიის აღწერა პროდუქტების ქვემოთ */
		public static function term_text() {
			if ( is_product_taxonomy() && ! is_paged() ) {
				$t = get_queried_object();
				if ( $t && ! empty( $t->description ) ) {
					echo '<section class="xh-term"><h2>' . esc_html( $t->name ) . ': რა უნდა იცოდეთ</h2>' . wp_kses_post( wpautop( $t->description ) ) . '</section>';
				}
			}
		}

		public static function qa() {
			$min = 0;
			foreach ( self::items() as $x ) {
				$v = (float) $x['p']->get_price();
				if ( 'basin' === $x['w'] && $v > 0 && ( ! $min || $v < $min ) ) {
					$min = $v;
				}
			}
			$q = array(
				array( 'როგორ ვიყიდო ონკანი ხელობა მარკეტში?', 'აირჩიეთ მოდელი და ფერი და დააჭირეთ ღილაკს „ყიდვა WhatsApp-ით“. WhatsApp მზა ტექსტით გაიხსნება, დარჩება მხოლოდ გაგზავნა. თუ WhatsApp არ გაქვთ, დაამატეთ პროდუქტი კალათაში და დატოვეთ ტელეფონი.' ),
				array( 'როდის ვიხდი?', 'პროდუქტის მიღებისას. წინასწარ გადახდა არ არის საჭირო.' ),
			);
			if ( $min ) {
				$q[] = array( 'რა ღირს ხელსაბანის შემრევი?', 'ამჟამად ხელსაბანის შემრევის ფასი ' . $min . ' ლარიდან იწყება. ზუსტი ფასი და მარაგი ყველა ფერზე პროდუქტის გვერდზე ჩანს.' );
			}
			$q[] = array( 'მოერგება თუ არა შემრევი ჩემს ხელსაბანს?', 'გაზომეთ ხვრელის დიამეტრი ხელსაბანზე. უმეტეს ხელსაბანს ერთი, დაახლოებით 35 მმ-იანი ხვრელი აქვს. ყველა მოდელის ზომები ფოტოებთან ერთად დევს. თუ ეჭვი გაქვთ, გამოგვიგზავნეთ ხელსაბნის ფოტო WhatsApp-ში.' );
			$q[] = array( 'სანტექნიკოსსაც თქვენთან ვიპოვი?', 'დიახ. xeloba.ge-ზე განათავსეთ უფასო განაცხადი, ან აირჩიეთ სანტექნიკოსი პროფილებისა და ფასების მიხედვით.' );
			return $q;
		}
		public static function faq() {
			$o = '';
			foreach ( self::qa() as $q ) {
				$o .= '<details><summary>' . esc_html( $q[0] ) . '</summary><p>' . esc_html( $q[1] ) . '</p></details>';
			}
			return '<section class="xh-sec"><div class="xh-in xh-nar"><h2>ხშირი კითხვები</h2><div class="xh-faq">' . $o . '</div></div></section>';
		}
		public static function ld( $d, $j ) {
			if ( ! self::ok() || ! is_array( $d ) ) {
				return $d;
			}
			if ( is_product() ) {
				$p = wc_get_product( get_queried_object_id() );
				foreach ( $d as $k => $e ) {
					if ( $p && is_array( $e ) && isset( $e['@type'] ) && 'Product' === $e['@type'] ) {
						$m = $p->get_attribute( 'მასალა' );
						if ( $m ) {
							$d[ $k ]['material'] = $m;
						}
						if ( isset( $e['offers']['@type'] ) ) {
							$d[ $k ]['offers']['itemCondition'] = 'https://schema.org/NewCondition';
						}
					}
				}
				return $d;
			}
			if ( is_front_page() ) {
				$m = array();
				foreach ( self::qa() as $q ) {
					$m[] = array( '@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $q[1] ) );
				}
				$d['xhFaq'] = array( '@type' => 'FAQPage', '@id' => home_url( '/' ) . '#faq', 'mainEntity' => $m );
			} elseif ( ! is_shop() && ! is_product_category() ) {
				return $d;
			}
			$l = array();
			foreach ( self::items() as $x ) {
				if ( is_product_category() && ! has_term( get_queried_object_id(), 'product_cat', $x['id'] ) ) {
					continue;
				}
				$l[] = array( '@type' => 'ListItem', 'position' => count( $l ) + 1, 'url' => $x['u'], 'name' => $x['n'] );
			}
			if ( $l ) {
				$u           = is_product_category() ? get_term_link( get_queried_object_id(), 'product_cat' ) : home_url( is_shop() ? '/market/' : '/' );
				$d['xhList'] = array( '@type' => 'ItemList', '@id' => $u . '#products', 'name' => is_product_category() ? single_term_title( '', false ) : 'ხელობა მარკეტი', 'itemListElement' => $l );
			}
			return $d;
		}

		/* ---------- სტატიები ---------- */
		public static function inline( $c ) {
			if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || ! self::ok() || false !== strpos( $c, 'xh-inline' ) ) {
				return $c;
			}
			$best = null;
			$need = false !== mb_strpos( get_the_title(), 'ვენტილ' ) ? 'XM-07' : '';
			foreach ( self::items() as $x ) {
				if ( $need && $need === $x['p']->get_sku() && XM_Market::stock( $x['p'] ) > 0 ) {
					$best = $x;
					break;
				}
				if ( XM_Market::stock( $x['p'] ) > 0 && ( ! $best || 'basin' === $x['w'] ) ) {
					$best = $best && 'basin' === $best['w'] ? $best : $x;
				}
			}
			if ( ! $best ) {
				return $c;
			}
			$b = '<aside class="xh-inline"><a class="xh-im" href="' . esc_url( $best['u'] ) . '" tabindex="-1" aria-hidden="true">' . $best['p']->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) . '</a><div><small>ხელობა მარკეტი</small><strong><a href="' . esc_url( $best['u'] ) . '">' . esc_html( $best['n'] ) . '</a></strong><span>' . esc_html( $best['d'] ) . '</span></div><div class="xh-ib"><b>' . esc_html( self::price( $best ) ) . '</b><a class="xh-btn" href="' . esc_url( $best['u'] ) . '">ნახვა</a></div></aside>';
			$k = preg_split( '/(?=<h2[\s>])/i', $c );
			if ( count( $k ) > 3 ) {
				$k[2] = rtrim( $k[2] ) . $b;
				return implode( '', $k );
			}
			return $c . $b;
		}

		/* [xh_price id="500"]: მარკეტის მიმდინარე ფასი სტატიის ტექსტში */
		public static function sc_price( $a ) {
			foreach ( self::items() as $x ) {
				if ( (int) $x['id'] === (int) ( $a['id'] ?? 0 ) && (float) $x['p']->get_price() > 0 ) {
					return esc_html( $x['pr'] );
				}
			}
			return 'ნახეთ მარკეტში';
		}

		/* კალკულატორი: შედეგის ქვეშ მარკეტის პროდუქცია */
		const CALC = 346;
		public static function calc() {
			if ( ! is_page( self::CALC ) || ! self::ok() ) {
				return;
			}
			$o = '';
			foreach ( self::items() as $x ) {
				if ( XM_Market::stock( $x['p'] ) < 1 || (float) $x['p']->get_price() <= 0 ) {
					continue;
				}
				$u  = esc_url( $x['u'] );
				$o .= '<li><a class="xh-im" href="' . $u . '" tabindex="-1" aria-hidden="true">' . $x['p']->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) . '</a><div><a href="' . $u . '">' . esc_html( $x['n'] ) . '</a><b>' . esc_html( self::price( $x ) ) . '</b></div>' . ( class_exists( 'XM_Buy' ) ? XM_Buy::btn( $x['p'], 'calc', 'ყიდვა', 'xm-buy-h' ) : '<a class="xh-btn" href="' . $u . '">ნახვა</a>' ) . '</li>';
			}
			if ( ! $o ) {
				return;
			}
			echo '<aside id="xh-calc" hidden aria-label="ხელობა მარკეტი"><h3>აბაზანასაც განაახლებთ?</h3><p>ეს მოდელები მარაგშია, იხდით მიღებისას.</p><ul>' . $o . '</ul><nav><a href="' . esc_url( home_url( '/market/' ) ) . '">მთელი მარკეტი</a><a href="' . esc_url( home_url( '/onkanis-shecvla-fasi/' ) ) . '">რა ღირს ონკანის შეცვლა</a></nav></aside>'; // phpcs:ignore
			?>
<script>(function(){var a=document.getElementById('xh-calc'),r=document.getElementById('xbRes2'),s=document.getElementById('xbCat2');if(!a||!r)return;r.after(a);
function f(){if(!r.classList.contains('on'))return;var t=s&&s.selectedOptions[0]?s.selectedOptions[0].textContent:'';a.querySelector('h3').textContent=/სანტექნიკ/.test(t)?'ონკანს ცვლით? აირჩიეთ აქვე':/კაფელ/.test(t)?'აბაზანის კაფელს აგებთ? ონკანიც აქვეა':'აბაზანასაც განაახლებთ?';a.hidden=false}
new MutationObserver(f).observe(r,{attributes:true,childList:true,subtree:true});f()})();</script>
			<?php
		}

		/* მარკეტის ბლოკი ქვედა ნაწილის წინ: ყველგან, გარდა მაღაზიისა და მთავარი გვერდისა */
		public static function band() {
			if ( ! self::ok() || self::woo() || is_front_page() ) {
				return;
			}
			echo '<section class="xh-sec xh-band"><div class="xh-in"><div class="xh-h"><h2>ონკანები და შემრევები ხელობა მარკეტში</h2><a href="' . esc_url( home_url( '/market/' ) ) . '">მთელი მარკეტი</a></div><div class="xh-grid">' . self::cards( 'post', 3 ) . '</div></div></section>'; // phpcs:ignore
		}

		public static function css() {
			if ( self::ok() ) {
				echo '<style id="xh-css">' . self::$css . '</style>';
			}
		}
		public static $css = <<<'CSS'
:root{--xi:#0f1f3d;--xg:#e8b84b;--xgt:#8a5e0d;--xl:#dbe3ee;--xm:#52607a;--xb:#f1f5f9}
.xh-in{width:min(100% - 48px,1242px);margin:0 auto;box-sizing:border-box}
.xh-nav{background:#fff;border-bottom:1px solid var(--xl);font-size:15px}.xh-nav .xh-in{display:flex;align-items:center;gap:22px;min-height:56px}.xh-nav a{color:var(--xi);text-decoration:none}.xh-nav .xh-brand{font-weight:800;font-size:18px}
.xh-nav nav{display:flex;gap:4px;flex:1;overflow-x:auto;scrollbar-width:none}.xh-nav nav::-webkit-scrollbar{display:none}.xh-nav nav a{padding:8px 12px;border-radius:999px;color:var(--xm);white-space:nowrap}.xh-nav nav a:hover{background:var(--xb);color:var(--xi)}.xh-nav .xh-cart{font-weight:600;padding:8px 0}
.xh-nav a:focus-visible,.xh-btn:focus-visible,.xh-h a:focus-visible,.xh-card a:focus-visible,.xh-g a:focus-visible,.xh-faq summary:focus-visible{outline:3px solid #c8952a;outline-offset:2px;border-radius:8px}
.xh-hero{background:linear-gradient(135deg,#0f1f3d,#1e4080);color:#fff;padding:26px 0 44px}
.xh-hero-t{display:flex;justify-content:space-between;align-items:flex-end;gap:20px 40px;margin-bottom:22px}.xh-hero-t>div:first-child{max-width:800px}
.xh-kick{margin:0 0 6px!important;color:var(--xg);font-weight:700;font-size:15px;line-height:1.4}
.xh-hero h1{color:#fff!important;font-size:clamp(27px,2.9vw,40px)!important;line-height:1.18!important;font-weight:800;margin:0!important;text-align:left!important;text-wrap:balance;letter-spacing:0}
.xh-sub{margin:10px 0 0!important;color:#dbe4f3;font-size:17px;line-height:1.6;max-width:40em}
.xh-cta{display:flex;gap:12px;flex:none}
.xh-btn{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:12px 24px;border-radius:12px;background:var(--xg);color:var(--xi)!important;font-weight:800;font-size:16px;line-height:1.2;text-decoration:none!important;white-space:nowrap;box-sizing:border-box;transition:background .15s}.xh-btn:hover{background:#f3c861}
.xh-ghost{background:transparent;color:#fff!important;box-shadow:inset 0 0 0 1px rgba(255,255,255,.45)}.xh-ghost:hover{background:rgba(255,255,255,.12)}
.xh-stage{position:relative;aspect-ratio:21/10;border-radius:22px;overflow:hidden;background:#d9d4ca;box-shadow:0 24px 60px rgba(4,10,28,.45)}
.xh-pic,.xh-pic picture,.xh-pic img{position:absolute;inset:0;width:100%!important;height:100%!important;display:block;max-width:none;border-radius:0}.xh-pic img{object-fit:cover}
.xh-hs{position:absolute;left:var(--x);top:var(--y);width:0;height:0;text-decoration:none!important}.xh-hs i{position:absolute;left:-22px;top:-22px;width:44px;height:44px;display:grid;place-items:center}.xh-hs i:before{content:"";width:14px;height:14px;border-radius:50%;background:var(--xg);border:3px solid #fff;box-shadow:0 2px 10px rgba(6,14,34,.5);box-sizing:content-box}
.xh-hs span{position:absolute;left:18px;top:0;transform:translateY(-50%);white-space:nowrap;background:rgba(255,255,255,.95);color:var(--xi);font-size:14px;line-height:1.2;font-weight:600;padding:8px 12px;border-radius:10px;box-shadow:0 6px 18px rgba(6,14,34,.28);transition:background .2s,color .2s}.xh-hs em{font-style:normal}.xh-hs b{font-weight:800;margin-left:6px;color:var(--xgt)}.xh-hs:hover span,.xh-hs:focus-visible span{background:var(--xi);color:#fff}.xh-hs:hover b{color:var(--xg)}
.xh-3d{position:absolute;right:16px;bottom:14px;background:rgba(15,31,61,.82);color:#fff!important;font-size:14px;font-weight:700;line-height:1.2;padding:12px 18px;border-radius:999px;text-decoration:none!important}.xh-3d:hover{background:var(--xi)}
.xh-sec{padding:64px 0;background:#fff}.xh-alt,.xh-band{background:var(--xb)}.xh-sec h2{font-size:clamp(23px,2.5vw,32px)!important;line-height:1.25!important;font-weight:800;color:var(--xi)!important;margin:0!important;text-align:left!important;text-wrap:balance}
.xh-h{display:flex;align-items:baseline;justify-content:space-between;gap:12px 24px;margin:0 0 26px}.xh-h>a{color:#1e4080;font-weight:700;white-space:nowrap;text-underline-offset:4px;text-decoration:underline}
.xh-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}
.xh-card{background:#fff;border:1px solid var(--xl);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;transition:box-shadow .2s,border-color .2s;margin:0;padding:0}.xh-card:hover{box-shadow:0 14px 34px rgba(15,31,61,.12);border-color:#c3cfdf}
.xh-im{display:block;background:#f1f0ec}.xh-im img{width:100%!important;aspect-ratio:1;height:auto!important;object-fit:cover;display:block;margin:0!important;border-radius:0!important}
.xh-cb{padding:20px 22px 22px;display:flex;flex-direction:column;gap:10px;flex:1}.xh-cb h3{font-size:19px!important;line-height:1.35!important;font-weight:800;margin:0!important;text-align:left!important}.xh-cb h3 a{color:var(--xi);text-decoration:none}.xh-cb h3 a:hover{text-decoration:underline}.xh-cb p{margin:0!important;color:var(--xm);font-size:15px;line-height:1.55;text-align:left!important}
.xh-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:auto;padding-top:4px}.xh-row b{font-size:26px;line-height:1.1;font-weight:800;color:var(--xi)}.xh-dots{display:flex;gap:7px}.xh-dots i{width:20px;height:20px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(15,31,61,.28)}
.xh-cb small{display:flex;align-items:center;gap:7px;font-size:14px;color:#19703f;font-weight:600}.xh-cb small:before{content:"";width:8px;height:8px;border-radius:50%;background:#1f9d57}.xh-cb small.no{color:var(--xgt)}.xh-cb small.no:before{background:#c8952a}
.xh-bt{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:6px}.xh-bt a{min-height:48px!important;font-size:15px!important;padding:10px 12px!important}.xh-bt .xm-buy svg{width:19px;height:19px}.xh-more{display:flex;align-items:center;justify-content:center;border:1px solid #b9c5d6;border-radius:12px;color:var(--xi)!important;font-weight:700;text-decoration:none!important;box-sizing:border-box}.xh-more:hover{border-color:var(--xi);background:var(--xb)}
.xh-trust{list-style:none!important;margin:28px 0 0!important;padding:0!important;display:grid;grid-template-columns:repeat(3,1fr);gap:14px 24px}.xh-trust li{margin:0;padding:0 0 0 30px;position:relative;color:var(--xm);font-size:15px;line-height:1.5}.xh-trust li:before{content:"";position:absolute;left:5px;top:3px;width:7px;height:13px;border:solid #1f9d57;border-width:0 2.5px 2.5px 0;transform:rotate(42deg)}.xh-trust b{display:block;color:var(--xi)}
.xh-gg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}.xh-g{margin:0;padding:0}.xh-g a{display:block;text-decoration:none!important}.xh-g img{width:100%!important;aspect-ratio:16/10;object-fit:cover;border-radius:14px!important;display:block;margin:0 0 12px!important;height:auto!important}.xh-g h3{font-size:18px!important;line-height:1.4!important;font-weight:700;color:var(--xi)!important;margin:0!important;text-align:left!important}.xh-g a:hover h3{text-decoration:underline}
.xh-nar{max-width:860px}.xh-faq{margin:22px 0 0!important;display:grid;gap:10px}.xh-faq details{border:1px solid var(--xl);border-radius:14px;background:#fff}.xh-faq summary{cursor:pointer;list-style:none;padding:17px 22px;font-weight:700;font-size:17px;line-height:1.4;color:var(--xi);display:flex;justify-content:space-between;gap:16px;align-items:center}.xh-faq summary::-webkit-details-marker{display:none}.xh-faq summary:after{content:"";width:9px;height:9px;border:solid var(--xgt);border-width:0 2px 2px 0;transform:rotate(45deg);flex:none;margin-top:-5px}.xh-faq details[open] summary:after{transform:rotate(-135deg);margin-top:5px}.xh-faq p{margin:0!important;padding:0 22px 20px;color:#33415c;font-size:16px;line-height:1.7;text-align:left!important}
.xh-craft{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:30px 56px;align-items:start}.xh-craft p{margin:14px 0 22px!important;color:var(--xm);font-size:17px;line-height:1.65;text-align:left!important}.xh-craft .xh-cta{flex-wrap:wrap}.xh-dark{background:var(--xi)!important;color:#fff!important}.xh-dark:hover{background:#1e4080!important}.xh-line{background:transparent!important;box-shadow:inset 0 0 0 1px #b9c5d6}.xh-line:hover{background:var(--xb)!important}
.xh-chips{display:flex;flex-wrap:wrap;gap:8px}.xh-chips a{border:1px solid var(--xl);border-radius:999px;padding:9px 15px;font-size:15px;line-height:1.3;color:var(--xi);text-decoration:none;background:#fff}.xh-chips a:hover{border-color:var(--xi);background:var(--xb)}
.xh-says{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(290px,1fr);gap:18px;overflow-x:auto;margin:26px 0 0;padding:2px 2px 10px;scroll-snap-type:x proximity}.xh-says figure{margin:0;padding:20px 22px;border:1px solid var(--xl);border-radius:16px;background:#fff;scroll-snap-align:start;display:flex;flex-direction:column;gap:12px}.xh-says blockquote{margin:0!important;padding:0!important;border:0!important;font-size:15px;line-height:1.6;color:#33415c;font-style:normal;background:none!important}.xh-says figcaption{margin:auto 0 0;font-size:14px;color:var(--xm);text-align:left}.xh-says figcaption b{color:var(--xi);display:block}
.xh-inline{display:grid;grid-template-columns:132px 1fr auto;gap:20px;align-items:center;margin:34px 0;padding:14px 20px 14px 14px;border:1px solid var(--xl);border-radius:18px;background:#fff;box-shadow:0 8px 24px rgba(15,31,61,.07)}.xh-inline .xh-im{border-radius:12px;overflow:hidden}.xh-inline small{display:block;color:var(--xgt);font-weight:700;font-size:14px}.xh-inline strong{display:block;font-size:19px;line-height:1.35;margin:3px 0 5px}.xh-inline strong a{color:var(--xi)!important;text-decoration:none}.xh-inline span{display:block;color:var(--xm);font-size:15px;line-height:1.5}.xh-ib{display:grid;gap:10px;justify-items:center}.xh-ib b{font-size:24px;line-height:1;color:var(--xi);white-space:nowrap}
.xh-foot{background:#0f1f3d;padding:46px 0 26px;border-bottom:1px solid rgba(255,255,255,.12)}.xh-foot nav{display:grid;grid-template-columns:1.5fr 1.5fr 1fr 1fr;gap:28px 36px}.xh-foot strong{display:block;color:#fff;font-size:17px;font-weight:800;margin:0 0 10px}.xh-foot ul{list-style:none!important;margin:0!important;padding:0!important}.xh-foot li{margin:0;padding:0}.xh-foot a{display:inline-block;padding:6px 0;color:#c9d5e8!important;font-size:15px;line-height:1.4;text-decoration:none}.xh-foot a:hover,.xh-foot a:focus-visible{color:#fff!important;text-decoration:underline;text-underline-offset:4px}
.xh-term{max-width:820px;margin:44px 0 10px}.xh-term h2{font-size:clamp(21px,2.1vw,27px)!important;font-weight:800;color:var(--xi);margin:0 0 12px!important}.xh-term p{color:#33415c;font-size:17px;line-height:1.75;margin:0}.xh-term a{color:#1e4080;font-weight:600;text-decoration:underline;text-underline-offset:3px}
.woocommerce ul.products li.product .product-details{display:flex;flex-direction:column}.woocommerce ul.products li.product .product-details .xm-buy-s{order:8;margin:14px 0 0!important;width:100%;box-sizing:border-box;min-height:50px}html body .woocommerce ul.products li.product .product-details,html body.woocommerce ul.products li.product .product-details{padding-bottom:18px!important}html body ul.products li.product.product .product-details .product-action-wrap{order:9;margin:8px 0 0!important;padding:0!important}.woocommerce ul.products li.product .product-action-wrap .button{text-transform:none!important;background:transparent!important;color:var(--xi)!important;box-shadow:inset 0 0 0 1px #b9c5d6!important;width:100%;min-height:46px;font-weight:700}.woocommerce ul.products li.product .product-action-wrap .button:hover{box-shadow:inset 0 0 0 1px var(--xi)!important;background:var(--xb)!important}.woocommerce ul.products li.product .star-rating{margin:0 0 8px!important;align-self:flex-start}.woocommerce ul.products li.product .xm-stock{margin-bottom:auto}
@media(min-width:1000px){.woocommerce ul.products:not(:has(li.product:nth-child(4))){grid-template-columns:repeat(3,minmax(0,1fr))!important}}
@media(max-width:600px){html body.archive ul.products.products,html body ul.products.products:has(li.product:only-child){grid-template-columns:minmax(0,1fr)!important}}
.single-post .entry-header.post-title:before{content:"✦ რჩევები"!important}
@media(max-width:1000px){.xh-hero-t{flex-direction:column;align-items:flex-start}.xh-grid,.xh-gg{grid-template-columns:repeat(2,minmax(0,1fr))}.xh-craft{grid-template-columns:1fr}}
#xh-calc#xh-calc{margin:18px 0 0;padding:20px;border:1px solid var(--xl);border-radius:14px;background:#fff}#xh-calc#xh-calc[hidden]{display:none}#xh-calc h3{margin:0!important;font-size:19px!important;line-height:1.35!important;font-weight:800;color:var(--xi)!important;text-align:left!important}#xh-calc p{margin:4px 0 12px!important;color:var(--xm);font-size:15px;line-height:1.5}#xh-calc ul{list-style:none;margin:0!important;padding:0!important}#xh-calc li{display:grid;grid-template-columns:72px minmax(0,1fr) auto;gap:14px;align-items:center;padding:12px 0;margin:0;border-top:1px solid var(--xl)}#xh-calc .xh-im{border-radius:10px;overflow:hidden;display:block;line-height:0}#xh-calc .xh-im img{width:72px;height:72px;object-fit:cover;border-radius:0;margin:0}#xh-calc li div a{display:block;color:var(--xi)!important;font-weight:700;font-size:16px;line-height:1.35;text-decoration:none}#xh-calc li div a:hover{text-decoration:underline}#xh-calc li b{display:block;margin-top:4px;font-size:18px;line-height:1.2;color:var(--xi)}#xh-calc .xm-buy{width:auto;min-height:46px;padding:10px 16px}#xh-calc nav{display:flex;flex-wrap:wrap;gap:4px 24px;padding-top:10px;border-top:1px solid var(--xl)}#xh-calc nav a{padding:8px 0;color:#1e4080!important;font-weight:700;font-size:16px;line-height:1.4;text-decoration:underline;text-underline-offset:4px}
@media(max-width:760px){.xh-in{width:calc(100% - 36px)}.xh-nav .xh-in{gap:12px}.xh-hero{padding:26px 0 0}.xh-hero .xh-in{width:100%}.xh-hero-t{padding:0 18px;margin-bottom:20px}.xh-cta{width:100%}.xh-cta .xh-btn{flex:1}.xh-sub{font-size:16px}.xh-stage{aspect-ratio:15/16;border-radius:0;box-shadow:none}.xh-hs{left:var(--mx);top:var(--my)}.xh-hs em{display:none}.xh-hs b{margin:0}.xh-hs span{font-size:14px;padding:7px 10px;left:15px}.xh-sec{padding:44px 0}.xh-h{flex-direction:column;gap:8px;margin-bottom:20px}.xh-trust{grid-template-columns:1fr}.xh-inline{grid-template-columns:84px 1fr;gap:14px;padding:12px}.xh-inline span{display:none}.xh-ib{grid-column:1/-1;grid-template-columns:auto 1fr;width:100%;align-items:center}.xh-ib .xh-btn{width:100%}#xh-calc#xh-calc{padding:16px 14px}#xh-calc li{grid-template-columns:72px minmax(0,1fr);gap:12px}#xh-calc .xm-buy{grid-column:1/-1;min-height:48px}.single-post .entry-content .wp-block-table table{table-layout:auto}.single-post .entry-content .wp-block-table :is(td,th){word-break:normal;overflow-wrap:break-word;hyphens:none;padding-left:12px;padding-right:12px}.single-post .entry-content .wp-block-table tr:has(>:nth-child(3))>*{padding:10px 7px;font-size:15px}}
@media(max-width:900px){.xh-foot nav{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.xh-foot nav{grid-template-columns:1fr;gap:24px}.xh-foot a{padding:9px 0}.xh-grid,.xh-gg{grid-template-columns:1fr}.xh-g a{display:grid;grid-template-columns:116px 1fr;gap:14px;align-items:center}.xh-g img{margin:0!important;aspect-ratio:1.2}.xh-g h3{font-size:16px!important}}
CSS;
	}
	XM_Site::init();
}
