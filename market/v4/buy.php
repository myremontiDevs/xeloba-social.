/**
 * ხელობა მარკეტი: ყიდვა WhatsApp-ით და შეტყობინება.
 *
 * „ყიდვა WhatsApp-ით“ ხსნის WhatsApp-ს მზა ტექსტით (მოდელი, ფერი, რაოდენობა, ფასი, ბმული, კოდი).
 * იმავე წამს ჩანაწერი ჩნდება ადმინში: პროდუქტები > WhatsApp შეკვეთები, და იგზავნება წერილი
 * იმ მისამართზე, რომელზეც მაღაზიის ახალი შეკვეთები მოდის.
 * ნომერი იცვლება სნიპეტში „ხელობა მარკეტი: დიზაინი“ (const WA).
 * მყიდველის პირადი მონაცემი არ ინახება.
 */
if ( ! class_exists( 'XM_Buy' ) ) {
	class XM_Buy {
		const ICON = '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a9.9 9.9 0 0 0-8.5 15L2 22l5.1-1.4A10 10 0 1 0 12 2Zm0 18.1a8.100 8.100 0 0 1-4.200-1.150l-.3-.180-3 .8.800-2.900-.2-.3A8.100 8.100 0 1 1 12 20.100Zm4.500-6c-.25-.13-1.460-.720-1.690-.800-.230-.090-.390-.130-.560.120-.160.250-.640.800-.780.970-.150.160-.290.180-.540.060-1.460-.730-2.420-1.300-3.380-2.950-.260-.440.260-.410.730-1.350.080-.170.040-.310-.020-.440l-.760-1.830c-.200-.480-.400-.410-.560-.420h-.470c-.170 0-.440.060-.670.310-.230.250-.870.850-.870 2.080s.900 2.410 1.020 2.580c.130.160 1.760 2.690 4.270 3.770 1.590.690 2.210.740 3 .630.480-.070 1.460-.600 1.670-1.180.210-.580.210-1.070.150-1.180-.060-.100-.230-.160-.480-.290Z"/></svg>';

		public static function init() {
			add_action( 'init', array( __CLASS__, 'cpt' ) );
			add_action( 'wp', array( __CLASS__, 'swap' ) );
			add_action( 'wp_head', array( __CLASS__, 'css' ), 102 );
			add_action( 'wp_footer', array( __CLASS__, 'js' ), 102 );
			add_action( 'wp_ajax_xm_lead', array( __CLASS__, 'lead' ) );
			add_action( 'wp_ajax_nopriv_xm_lead', array( __CLASS__, 'lead' ) );
			add_filter( 'manage_xm_lead_posts_columns', array( __CLASS__, 'cols' ) );
			add_action( 'manage_xm_lead_posts_custom_column', array( __CLASS__, 'col' ), 10, 2 );
			add_action( 'admin_menu', array( __CLASS__, 'bubble' ), 99 );
			add_filter( 'post_row_actions', array( __CLASS__, 'row' ), 10, 2 );
		}

		public static function cpt() {
			register_post_type(
				'xm_lead',
				array(
					'labels'          => array( 'name' => 'WhatsApp შეკვეთები', 'singular_name' => 'WhatsApp შეკვეთა', 'not_found' => 'ჯერ არ არის. ჩანაწერი ჩნდება, როცა ვინმე „ყიდვას“ დააჭერს.', 'search_items' => 'ძებნა' ),
					'public'          => false,
					'show_ui'         => true,
					'show_in_menu'    => 'edit.php?post_type=product',
					'show_in_rest'    => false,
					'supports'        => array( 'title' ),
					'capability_type' => 'post',
					'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
					'map_meta_cap'    => true,
				)
			);
		}

		/* ---------- ღილაკები ---------- */
		public static function data( $p, $src ) {
			return array( 'id' => $p->get_id(), 'n' => $p->get_name(), 'u' => $p->get_permalink(), 'p' => (float) $p->get_price(), 'k' => $p->is_in_stock() && $p->is_purchasable() ? 1 : 0, 's' => $src );
		}
		public static function btn( $p, $src, $text, $class = '' ) {
			$d = self::data( $p, $src );
			$t = ( $d['k'] ? 'გამარჯობა! მინდა შევიძინო: ' : 'გამარჯობა! მაინტერესებს: ' ) . $d['n'] . ' ' . $d['u'];
			return '<a class="xm-buy ' . esc_attr( $class ) . '" href="' . esc_url( 'https://wa.me/' . XM_Market::WA . '?text=' . rawurlencode( $t ) ) . '" target="_blank" rel="noopener nofollow" data-b="' . esc_attr( wp_json_encode( $d ) ) . '">' . self::ICON . '<span>' . esc_html( $text ) . '</span></a>';
		}
		public static function swap() {
			if ( ! class_exists( 'XM_Market' ) ) {
				return;
			}
			remove_action( 'woocommerce_after_add_to_cart_button', array( 'XM_Market', 'whatsapp' ) );
			add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'product' ) );
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'noprice' ), 31 );
			add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'card' ), 40 );
		}
		public static function product() {
			global $product;
			echo self::btn( $product, 'product', 'ყიდვა WhatsApp-ით' ); // phpcs:ignore
			echo '<p class="xm-buy-n">ტექსტი უკვე დაწერილია: მოდელი, ფერი და ფასი. დარჩება მხოლოდ გაგზავნა.</p>';
		}
		public static function noprice() {
			global $product;
			if ( $product && ! ( (float) $product->get_price() > 0 ) ) {
				echo '<div class="xm-soon"><p><b>მალე გაყიდვაში.</b> მოგვწერეთ, რომელი ფერი გაინტერესებთ, და პირველს შეგატყობინებთ ფასს.</p>' . self::btn( $product, 'product', 'შემატყობინეთ WhatsApp-ით' ) . '</div>'; // phpcs:ignore
			}
		}
		public static function card() {
			global $product;
			$d = self::data( $product, 'card' );
			echo self::btn( $product, 'card', $d['k'] ? 'ყიდვა' : 'შემატყობინეთ', 'xm-buy-s' ); // phpcs:ignore
		}

		/* ---------- ჩანაწერი და წერილი ---------- */
		public static function lead() {
			$h = wp_parse_url( home_url(), PHP_URL_HOST );
			$o = wp_parse_url( $_SERVER['HTTP_ORIGIN'] ?? wp_get_raw_referer(), PHP_URL_HOST );
			$a = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
			if ( $o !== $h || '' === $a || preg_match( '/bot|crawl|spider|slurp|headless/i', $a ) ) {
				wp_die( '', '', array( 'response' => 204 ) );
			}
			$p = function_exists( 'wc_get_product' ) ? wc_get_product( absint( $_POST['id'] ?? 0 ) ) : null;
			if ( ! $p || 'publish' !== $p->get_status() ) {
				wp_die( '', '', array( 'response' => 204 ) );
			}
			$w = md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt() );
			$n = (int) get_transient( 'xm_l_' . $w );
			if ( $n >= 12 ) {
				wp_die( '', '', array( 'response' => 204 ) );
			}
			set_transient( 'xm_l_' . $w, $n + 1, HOUR_IN_SECONDS );

			$code = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $_POST['code'] ?? '' ) ) );
			$code = 'W-' . substr( $code ? $code : wp_generate_password( 5, false ), 0, 5 );
			$feri = mb_substr( sanitize_text_field( wp_unslash( $_POST['c'] ?? '' ) ), 0, 40 );
			$qty  = max( 1, min( 50, absint( $_POST['q'] ?? 1 ) ) );
			$src  = array( 'product' => 'პროდუქტის გვერდი', 'card' => 'კატალოგის ბარათი', 'room' => '3D აბაზანა', 'home' => 'მთავარი გვერდი', 'calc' => 'კალკულატორი', 'post' => 'სტატია' );
			$from = $src[ $_POST['s'] ?? '' ] ?? 'საიტი';
			$sum  = (float) $p->get_price();
			$is   = $p->is_in_stock() && $p->is_purchasable();
			foreach ( $p->is_type( 'variable' ) ? $p->get_children() : array() as $id ) {
				$v = wc_get_product( $id );
				if ( $v && '' !== $feri && $v->get_attribute( 'pa_feri' ) === $feri ) {
					$sum = (float) $v->get_price();
					$is  = $v->is_in_stock() && $v->is_purchasable();
				}
			}
			$add = ! empty( $_POST['a'] );
			$sum = $sum * $qty;
			if ( $add && class_exists( 'XM_Plus' ) ) {
				$x = XM_Plus::addon_variation();
				if ( $x ) {
					$sum += (float) ( $x[1] ? wc_get_product( $x[1] ) : $x[0] )->get_price();
				}
			}
			$me    = current_user_can( 'manage_woocommerce' );
			$title = $p->get_name() . ( $feri ? ', ' . $feri : '' ) . ( $qty > 1 ? ' × ' . $qty : '' ) . ( $add ? ' + კუთხის ვენტილები' : '' );
			$id    = wp_insert_post(
				array(
					'post_type'   => 'xm_lead',
					'post_status' => 'publish',
					'post_title'  => $code . ' · ' . $title,
					'meta_input'  => array( '_xm_sum' => $sum, '_xm_from' => $from, '_xm_kind' => $is ? 'ყიდვა' : 'შემატყობინეთ', '_xm_new' => 1, '_xm_me' => $me ? 1 : 0, '_xm_pid' => $p->get_id() ),
				)
			);
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			}
			$t = 'xm_m_' . md5( $w . $p->get_id() );
			if ( $id && ! $me && ! get_transient( $t ) ) {
				set_transient( $t, 1, 30 * MINUTE_IN_SECONDS );
				$to = '';
				foreach ( WC()->mailer()->get_emails() as $e ) {
					if ( $e instanceof WC_Email_New_Order ) {
						$to = $e->get_recipient();
					}
				}
				wp_mail(
					$to ? $to : get_option( 'admin_email' ),
					'WhatsApp ' . ( $is ? 'შეკვეთა ' : 'კითხვა ' ) . $code . ': ' . $title,
					"საიტზე დააჭირეს ღილაკს „" . ( $is ? 'ყიდვა' : 'შემატყობინეთ' ) . "“ და გადავიდნენ WhatsApp-ში.\n\nკოდი: $code\nპროდუქტი: $title\nჯამი: " . ( $sum > 0 ? $sum . ' ₾' : 'ფასი ჯერ არ წერია' ) . "\nსაიდან: $from\n\nიმავე კოდს მყიდველის WhatsApp მესიჯშიც ნახავთ. თუ მესიჯი არ მოვიდა, მყიდველს ჯერ არ გაუგზავნია.\n\nყველა ჩანაწერი: " . admin_url( 'edit.php?post_type=xm_lead' )
				);
			}
			wp_die( '', '', array( 'response' => 204 ) );
		}

		/* ---------- ადმინი ---------- */
		public static function fresh() {
			return get_posts( array( 'post_type' => 'xm_lead', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => '_xm_new', 'meta_value' => 1 ) ); // phpcs:ignore
		}
		public static function bubble() {
			global $submenu, $menu;
			$n = count( self::fresh() );
			if ( ! $n ) {
				return;
			}
			$b = ' <span class="awaiting-mod"><span>' . $n . '</span></span>';
			foreach ( $submenu['edit.php?post_type=product'] ?? array() as $i => $s ) {
				if ( 'edit.php?post_type=xm_lead' === $s[2] ) {
					$submenu['edit.php?post_type=product'][ $i ][0] .= $b; // phpcs:ignore
				}
			}
			foreach ( $menu as $i => $s ) {
				if ( 'edit.php?post_type=product' === $s[2] ) {
					$menu[ $i ][0] .= $b; // phpcs:ignore
				}
			}
		}
		public static function cols( $c ) {
			return array( 'cb' => $c['cb'], 'title' => 'კოდი და პროდუქტი', 'xm_sum' => 'ჯამი', 'xm_kind' => 'რა უნდოდა', 'xm_from' => 'საიდან', 'date' => 'თარიღი' );
		}
		public static function col( $c, $id ) {
			if ( 'xm_sum' === $c ) {
				$s = (float) get_post_meta( $id, '_xm_sum', true );
				echo esc_html( $s > 0 ? $s . ' ₾' : '–' );
			} elseif ( 'xm_kind' === $c ) {
				echo esc_html( get_post_meta( $id, '_xm_kind', true ) . ( get_post_meta( $id, '_xm_me', true ) ? ' (თქვენ დააჭირეთ)' : '' ) );
				if ( get_post_meta( $id, '_xm_new', true ) ) {
					echo ' <strong style="color:#14803f">ახალი</strong>';
					delete_post_meta( $id, '_xm_new' );
				}
			} elseif ( 'xm_from' === $c ) {
				echo esc_html( get_post_meta( $id, '_xm_from', true ) );
			}
		}
		public static function row( $a, $p ) {
			if ( 'xm_lead' === $p->post_type ) {
				unset( $a['inline hide-if-no-js'], $a['edit'] );
			}
			return $a;
		}

		public static function css() {
			echo '<style id="xm-buy-css">' . self::$css . '</style>';
		}
		public static function js() {
			if ( ! class_exists( 'XM_Market' ) ) {
				return;
			}
			$x = class_exists( 'XM_Plus' ) ? XM_Plus::addon_variation() : null;
			$c = array( 'wa' => XM_Market::WA, 'x' => admin_url( 'admin-ajax.php', 'relative' ), 'ad' => $x ? array( 'კუთხის ვენტილები, წყვილი', (float) ( $x[1] ? wc_get_product( $x[1] ) : $x[0] )->get_price() ) : null );
			echo '<script id="xm-buy-js">var XM_WA=' . wp_json_encode( $c ) . ';' . self::$js . '</script>'; // phpcs:ignore
		}

		public static $css = <<<'CSS'
a.xm-buy{display:flex;align-items:center;justify-content:center;gap:10px;background:#14803f;color:#fff!important;font-weight:800;font-size:17px;line-height:1.2;border-radius:12px;min-height:56px;padding:12px 20px;text-decoration:none!important;transition:background .15s;box-sizing:border-box}
a.xm-buy:hover{background:#0f6a33}a.xm-buy:focus-visible{outline:3px solid #c8952a;outline-offset:2px}a.xm-buy svg{flex:none}
.xm div.product form.cart a.xm-buy{flex:1 1 100%;order:2}.xm div.product form.cart .xm-add{order:1}.xm div.product form.cart .xm-buy-n{order:3;flex:1 1 100%;margin:-4px 0 4px;font-size:14px;line-height:1.5;color:var(--mut);text-align:center}
.xm div.product form.cart .quantity{order:4}.xm div.product form.cart .single_add_to_cart_button{order:5;background:#fff!important;color:var(--ink)!important;border:1px solid #b9c5d6!important;font-weight:700;font-size:16px;box-shadow:none}.xm div.product form.cart .single_add_to_cart_button:hover{background:var(--bg)!important;border-color:var(--ink)!important}
.xm-soon{margin:18px 0 0;padding:18px;border:1px solid var(--line);border-radius:14px;background:#f8fafc}.xm-soon p{margin:0 0 14px;font-size:16px;line-height:1.55;color:var(--ink)}
a.xm-buy.xm-buy-s{min-height:46px;font-size:15px;padding:10px 14px;border-radius:10px;margin:8px 18px 18px}a.xm-buy.xm-buy-s svg{width:18px;height:18px}.xm ul.products li.product .product-details{padding-bottom:0!important}
.xm-bar a.xm-buy{min-height:48px;padding:10px 20px;font-size:16px}.xm-bar a.xm-buy svg{width:20px;height:20px}
@media(max-width:767px){a.xm-buy.xm-buy-s{margin:6px 12px 14px;padding:10px 8px}}
CSS;

		public static $js = <<<'JS'
(function(){var d=document,W=XM_WA;
function code(){var a='ABCDEFGHJKLMNPQRSTUVWXYZ23456789',s='';for(var i=0;i<5;i++)s+=a[Math.floor(Math.random()*a.length)];return s}
function form(b){var f=d.querySelector('div.product form.cart');if(!f)return b;var s=f.querySelector('select[name="attribute_pa_feri"]'),q=f.querySelector('input.qty'),a=f.querySelector('input[name="xm_addon"]'),pv=window.jQuery&&jQuery(f).data('product_variations');
if(s&&s.value){b.c=s.options[s.selectedIndex].text;if(pv&&pv.length)pv.forEach(function(v){if(v.attributes.attribute_pa_feri===s.value){b.p=v.display_price;b.k=v.is_in_stock?1:0}})}
b.q=q?Math.max(1,parseInt(q.value,10)||1):1;if(a&&a.checked&&b.k&&W.ad)b.a=1;return b}
function text(b,c){var L=[b.k?'გამარჯობა! მინდა შევიძინო:':'გამარჯობა! შემატყობინეთ, როცა გაყიდვაში იქნება:'],n=b.n+(b.c?', ფერი: '+b.c:'')+(b.q>1?' × '+b.q:'');L.push('• '+n+(b.p>0?' – '+b.p*(b.q||1)+' ₾':''));if(b.a){L.push('• '+W.ad[0]+' – '+W.ad[1]+' ₾');L.push('ჯამი: '+(b.p*(b.q||1)+W.ad[1])+' ₾')}L.push(b.u);L.push('კოდი: W-'+c);return L.join('\n')}
window.XM_BUY=function(a){var b;try{b=JSON.parse(a.dataset.b)}catch(e){return}if(b.s==='product')b=form(b);var c=code();a.href='https://wa.me/'+W.wa+'?text='+encodeURIComponent(text(b,c));
try{var f=new FormData();f.append('action','xm_lead');f.append('id',b.id);f.append('c',b.c||'');f.append('q',b.q||1);f.append('s',b.s||'');f.append('code',c);if(b.a)f.append('a',1);if(!(navigator.sendBeacon&&navigator.sendBeacon(W.x,f)))fetch(W.x,{method:'POST',body:f,keepalive:true,credentials:'same-origin'})}catch(e){}
if(window.gtag)gtag('event','whatsapp_order',{item:b.n,value:b.p||0,currency:'GEL',place:b.s})};
d.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a.xm-buy');if(a)window.XM_BUY(a)},true);
var main=d.querySelector('div.product form.cart a.xm-buy'),$=window.jQuery,fm=d.querySelector('div.product form.cart');
function lab(){if(!main)return;var b=form(JSON.parse(main.dataset.b)),t=b.k?'ყიდვა WhatsApp-ით':'შემატყობინეთ, როცა მოვა';d.querySelectorAll('a.xm-buy.xm-main,.xm-bar a.xm-buy').forEach(function(x){x.querySelector('span').textContent=x.closest('.xm-bar')?(b.k?'ყიდვა':'შემატყობინეთ'):t});var ad=fm.querySelector('.xm-add'),nt=fm.querySelector('.xm-buy-n');if(ad)ad.classList.toggle('off',!b.k);if(nt)nt.hidden=!b.k}
if(main){main.classList.add('xm-main');var bb=d.querySelector('.xm-bar button');if(bb){var k=main.cloneNode(true);k.classList.remove('xm-main');bb.replaceWith(k)}if($){$(fm).on('found_variation reset_data change',function(){setTimeout(lab,0)});setTimeout(lab,750)}lab()}
})();
JS;
	}
	XM_Buy::init();
}
