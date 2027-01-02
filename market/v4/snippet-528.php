/**
 * ხელობა მარკეტი: 3D აბაზანა მაღაზიის მთავარ გვერდზე და 360° ხედი პროდუქტის გვერდზე.
 *
 * შემრევზე დაჭერა ახლოდან აჩვენებს მოდელს (მობრუნება, მიახლოება, ფერი), იქიდან კი პროდუქტის გვერდი იხსნება.
 * ფასი, მარაგი, ფერი და სახელი მოდის პროდუქტებიდან (ადმინი > პროდუქტები), აქ არაფერი იწერება ხელით.
 * რომელი პროდუქტი სად დგას: $map (არტიკული => ოთახი, მოკლე სახელი, წერტილის ადგილი სურათზე).
 * 3D ფაილები: wp-content/uploads/market-3d/. თუ ისინი წაიშალა, ბრუნდება ძველი მთავარი ბლოკი.
 */
if ( ! class_exists( 'XM_Room' ) ) {
	class XM_Room {
		const V = '4';

		public static $map = array(
			'XM-02' => array( 'bath', '„გედი“', 29.41, 37.73, 20.7, 42.21 ),
			'XM-08' => array( 'bath', 'გამოსაწევი, ასაწევი', 62.46, 37.73, 67.73, 42.21 ),
			'XM-07' => array( 'bath', 'კუთხის ვენტილი', 42.16, 78.14, 38.85, 67.86 ),
		);

		public static function init() {
			add_action( 'wp', array( __CLASS__, 'swap' ) );
			add_action( 'woocommerce_before_single_product_summary', array( __CLASS__, 'p360' ), 25 );
		}

		public static function show() {
			return function_exists( 'is_shop' ) && class_exists( 'XM_Market' ) && class_exists( 'XM_Plus' ) && is_shop() && ! is_search() && ! is_paged();
		}

		public static function dir() {
			$u = wp_upload_dir( null, false );
			return array( $u['basedir'] . '/market-3d/', $u['baseurl'] . '/market-3d/' );
		}

		public static function swap() {
			if ( function_exists( 'is_product' ) && is_product() ) {
				add_action( 'wp_head', array( __CLASS__, 'css' ), 30 );
				add_action( 'wp_footer', array( __CLASS__, 'js' ), 30 );
			}
			if ( ! self::show() || ! file_exists( self::dir()[0] . 'room3d-' . self::V . '.js' ) ) {
				return;
			}
			remove_action( 'woocommerce_before_main_content', array( 'XM_Market', 'hero' ), 5 );
			add_action( 'woocommerce_before_main_content', array( __CLASS__, 'out' ), 5 );
			add_action( 'wp_head', array( __CLASS__, 'css' ), 30 );
			add_action( 'wp_footer', array( __CLASS__, 'js' ), 30 );
		}

		public static function css() {
			echo '<style id="xm-room-css">' . self::$style . '</style>';
		}

		public static function js() {
			echo '<script defer src="' . esc_url( self::dir()[1] . 'room-ui-' . self::V . '.js' ) . '"></script>';
		}

		public static function dot( $sku, $k ) {
			return '<button type="button" class="xm-dot" data-k="' . esc_attr( $sku ) . '" data-c="' . esc_attr( $k['s'] ) . '" aria-pressed="false" aria-label="ფერი: ' . esc_attr( $k['n'] ) . '" title="' . esc_attr( $k['n'] ) . '" style="--c:' . esc_attr( XM_Market::$colors[ $k['s'] ] ) . '"></button>';
		}

		const TOOLS = '<div class="xm-zoom" role="group" aria-label="მიახლოება"><button type="button" data-a="+" aria-label="მიახლოება">+</button><button type="button" data-a="-" aria-label="დაშორება">−</button><button type="button" data-a="0" aria-label="საწყისი ხედი">↺</button></div>';

		/* პროდუქტის გვერდი: 360° ღილაკი */
		public static function p360() {
			global $product;
			$sku = is_object( $product ) ? $product->get_sku() : '';
			if ( ! isset( self::$map[ $sku ] ) || ! class_exists( 'XM_Market' ) || ! class_exists( 'XM_Plus' ) || ! file_exists( self::dir()[0] . 'room3d-' . self::V . '.js' ) ) {
				return;
			}
			$c = array();
			$s = '';
			foreach ( XM_Plus::items() as $x ) {
				if ( $x['p']->get_sku() !== $sku ) {
					continue;
				}
				foreach ( $x['c'] as $k ) {
					$c[] = array( 's' => $k['s'] );
					if ( count( $x['c'] ) > 1 && isset( XM_Market::$colors[ $k['s'] ] ) ) {
						$s .= self::dot( $sku, $k );
					}
				}
			}
			$j = array( 'k' => $sku, 'c' => $c, 'b' => self::dir()[1], 'js' => 'room3d-' . self::V . '.js' );
			echo '<button type="button" id="xm-360" hidden data-x="' . esc_attr( wp_json_encode( $j ) ) . '"><span aria-hidden="true">360°</span> ახლოდან ნახვა</button><dialog id="xm-3dv" aria-label="პროდუქტის დათვალიერება 360°-ით"><canvas></canvas><button type="button" class="xm-x" data-a="x" aria-label="დახურვა">×</button>' . self::TOOLS . '<div class="xm-dots">' . $s . '</div><p>გადაათრიეთ: მობრუნება · ორჯერ დააჭირეთ დეტალს: მიახლოება</p></dialog>'; // phpcs:ignore
		}

		public static function out() {
			$by = array();
			foreach ( XM_Plus::items() as $x ) {
				$by[ $x['p']->get_sku() ] = $x;
			}
			$b  = self::dir()[1];
			$v  = self::V;
			$d  = array();
			$hs = '';
			$dk = '';
			$dd = '';
			$one = null;
			foreach ( self::$map as $sku => $m ) {
				if ( ! isset( $by[ $sku ] ) ) {
					continue;
				}
				$x = $by[ $sku ];
				$c = array();
				$s = '';
				$q = 0;
				foreach ( $x['c'] as $k ) {
					$c[] = array( 's' => $k['s'], 'n' => $k['n'], 'q' => $k['q'] );
					$q  += $k['q'];
					if ( count( $x['c'] ) > 1 && isset( XM_Market::$colors[ $k['s'] ] ) ) {
						$s .= self::dot( $sku, $k );
					}
				}
				$hp        = (float) $x['p']->get_price() > 0;
				$pr        = $hp ? $x['pr'] : 'მალე';
				$d[ $sku ] = array( 'u' => $x['u'], 'n' => $x['n'], 'p' => $pr, 'c' => $c, 'id' => $x['id'], 'v' => (float) $x['p']->get_price() );
				$one       = $x['p'];
				$hs       .= '<a class="xm-hs" data-s="' . esc_attr( $sku ) . '" href="' . esc_url( $x['u'] ) . '" aria-label="' . esc_attr( $x['n'] . ', ' . $pr . ', დათვალიერება' ) . '" style="--x:' . (float) $m[2] . '%;--y:' . (float) $m[3] . '%;--mx:' . (float) $m[4] . '%;--my:' . (float) $m[5] . '%"><i></i><span><em>' . esc_html( $m[1] ) . '</em><b>' . esc_html( $pr ) . '</b></span></a>';
				$dk       .= '<li class="xm-card" data-k="' . esc_attr( $sku ) . '"><a href="' . esc_url( $x['u'] ) . '">' . esc_html( $x['n'] ) . '</a><b>' . esc_html( $pr ) . ( $q || ! $hp ? '' : '<small>მარაგი ამოიწურა</small>' ) . '</b>' . ( $s ? '<div role="group" aria-label="ფერი">' . $s . '</div>' : '' ) . '<button type="button" class="xm-look">ახლოდან ნახვა 360°</button></li>';
				$dd       .= $s ? '<div class="xm-dots" data-k="' . esc_attr( $sku ) . '" role="group" aria-label="ფერი" hidden>' . $s . '</div>' : '';
			}
			$pic = '<picture><source media="(max-width:760px)" srcset="' . esc_url( $b . 'bath-m-' . $v . '.webp' ) . '"><img src="' . esc_url( $b . 'bath-w-' . $v . '.webp' ) . '" width="1600" height="762" alt="აბაზანა ხელობა მარკეტის ხელსაბანის შემრევებით: „გედი“, გამოსაწევი მოდელი და კუთხის ვენტილები" decoding="async" loading="eager" fetchpriority="high"></picture>';
			$j   = array( 'b' => $b, 'f' => array( 'js' => "room3d-$v.js", 'bath' => "bath-light-$v.webp" ), 'i' => $d );
			echo '<section class="xm-room" id="xm-room" data-x="' . esc_attr( wp_json_encode( $j ) ) . '"><div class="xm-w xm-room-h"><div><h1>ონკანები და ხელსაბანის შემრევები</h1><p>დააჭირეთ შემრევს: მოატრიალეთ, მიუახლოვდით და შეარჩიეთ ფერი.</p></div></div><div class="xm-w xm-stage">' . $pic . '<canvas aria-hidden="true"></canvas>' . $hs . '<p class="xm-room-tip" aria-hidden="true">გადაათრიეთ ან დააჭირეთ შემრევს</p><div class="xm-item" hidden><button type="button" class="xm-room-b" data-a="x">← აბაზანა</button>' . self::TOOLS . '<div class="xm-info"><div><b></b><small class="q"></small></div>' . $dd . '<span class="p"></span><a class="xm-more" href="#">დეტალურად</a>' . ( $one && class_exists( 'XM_Buy' ) ? XM_Buy::btn( $one, 'room', 'ყიდვა' ) : '' ) . '</div></div></div><ul class="xm-w xm-dock">' . $dk . '</ul></section><div class="xm-trust"><div class="xm-in"><span><b>ადგილზეა თბილისში</b> მარაგში მყოფი ფერი ლოდინის გარეშე</span><span><b>მარაგი ჩანს</b> ყველა მოდელსა და ფერზე</span><span><b>კითხვა გაქვთ?</b> WhatsApp-ში გიპასუხებთ</span></div></div>'; // phpcs:ignore
		}

		public static $style = <<<'CSS'
.xm-room{background:linear-gradient(135deg,var(--ink),var(--ink2));color:#fff;padding:26px 0 30px;overflow:hidden}.xm-room .xm-w{width:min(100% - 48px,1400px);margin:0 auto}.xm-room-h{display:flex;align-items:flex-end;justify-content:space-between;gap:20px 32px;margin-bottom:18px!important}.xm-room h1{color:#fff;font-size:clamp(22px,2.3vw,32px);line-height:1.25;margin:0;font-weight:800;text-wrap:balance}.xm-room-h p{margin:6px 0 0;color:#c9d5ea;font-size:15px;line-height:1.5}.xm-hs:focus-visible span,.xm-card a:focus-visible,.xm-room-b:focus-visible{outline:3px solid #fff;outline-offset:2px}.xm-stage{position:relative;aspect-ratio:21/10;border-radius:22px;overflow:hidden;background:#d9d4ca;touch-action:pan-y;user-select:none;-webkit-user-select:none;box-shadow:0 24px 60px rgba(4,10,28,.45);cursor:grab}.xm-room.drag .xm-stage{cursor:grabbing}.xm-stage picture,.xm-stage picture img,.xm-stage canvas{position:absolute;inset:0;width:100%!important;height:100%!important;display:block;border-radius:0;max-width:none}.xm-stage picture img{object-fit:cover;pointer-events:none}.xm-stage canvas{opacity:0;transition:opacity .5s;touch-action:pan-y}.xm-room.live canvas{opacity:1}.xm-hs{position:absolute;z-index:3;left:var(--x);top:var(--y);width:0;height:0;text-decoration:none!important;transition:opacity .25s}.xm-hs i{position:absolute;left:-22px;top:-22px;width:44px;height:44px;display:grid;place-items:center}.xm-hs i:before{content:"";width:14px;height:14px;border-radius:50%;background:var(--gold2);border:3px solid #fff;box-shadow:0 2px 10px rgba(6,14,34,.5);transition:transform .2s}.xm-hs i:after{content:"";position:absolute;width:20px;height:20px;border-radius:50%;border:2px solid #fff;animation:xmp 2.6s ease-out infinite}@keyframes xmp{from{transform:scale(1);opacity:.85}70%,to{transform:scale(2.1);opacity:0}}.xm-hs span{position:absolute;left:18px;top:0;transform:translateY(-50%);white-space:nowrap;background:rgba(255,255,255,.95);color:var(--ink);font-size:14px;line-height:1.2;font-weight:600;padding:8px 12px;border-radius:10px;box-shadow:0 6px 18px rgba(6,14,34,.28);transition:background .2s,color .2s}.xm-hs.l span{left:auto;right:18px}.xm-hs em{font-style:normal}.xm-hs b{font-weight:800;margin-left:6px;color:var(--goldt)}.xm-hs:hover span,.xm-hs.hi span{background:var(--ink);color:#fff}.xm-hs:hover b,.xm-hs.hi b{color:var(--gold2)}.xm-hs:hover i:before,.xm-hs.hi i:before{transform:scale(1.25)}.xm-hs.off{opacity:0;pointer-events:none}.xm-room-b{all:unset;position:absolute;z-index:4;left:16px;top:16px;cursor:pointer;background:rgba(255,255,255,.95);color:var(--ink);font-weight:700;font-size:14px;padding:11px 16px;border-radius:999px;box-shadow:0 6px 18px rgba(6,14,34,.28)}.xm-room .xm-room-tip{position:absolute;z-index:2;right:16px;bottom:14px;margin:0;background:rgba(15,31,61,.72);color:#fff;font-size:13px;line-height:1.2;padding:8px 13px;border-radius:999px;opacity:0;transition:opacity .4s;pointer-events:none}.xm-room.live .xm-room-tip:not(.off){opacity:1}.xm-room.focus .xm-room-tip,.xm-room.item .xm-room-tip{opacity:0!important}.xm-room.load .xm-stage:before{content:"";position:absolute;z-index:3;left:0;bottom:0;height:3px;width:35%;background:var(--gold2);animation:xml 1.1s ease-in-out infinite}@keyframes xml{from{transform:translateX(-100%)}to{transform:translateX(320%)}}.xm-dock{list-style:none;margin:14px auto 0!important;padding:0;display:grid;grid-auto-flow:column;grid-auto-columns:1fr;gap:12px}.xm-dock[hidden]{display:none}.xm-card{position:relative;margin:0;padding:14px 16px;border-radius:14px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);transition:background .2s,border-color .2s;display:grid;grid-template-columns:1fr auto;gap:10px 12px;align-items:end}.xm-card:hover,.xm-card.on{background:rgba(255,255,255,.15);border-color:var(--gold2)}.xm-card a{grid-column:1/-1;color:#fff!important;font-weight:700;font-size:15px;line-height:1.35;text-decoration:none!important;align-self:start}.xm-card b{color:var(--gold2);font-size:18px;font-weight:800;line-height:1}.xm-card b small{display:block;font-size:12px;font-weight:500;color:#c9d5ea;margin-top:5px}.xm-card div{display:flex;gap:4px;position:relative;z-index:1;margin:-10px -10px -10px 0}.xm-room .xm-card .xm-dot{all:unset;box-sizing:border-box;cursor:pointer;width:36px;height:36px;display:grid;place-items:center;border-radius:50%}.xm-room .xm-card .xm-dot:before{content:"";width:20px;height:20px;border-radius:50%;background:var(--c);box-shadow:0 0 0 1px rgba(255,255,255,.55)}.xm-room .xm-card .xm-dot[aria-pressed=true]:before{box-shadow:0 0 0 2px var(--ink2),0 0 0 4px var(--gold2)}.xm-room .xm-card .xm-dot:focus-visible{outline:2px solid #fff}.xm-stage:after{content:"";position:absolute;inset:0;z-index:2;background:#e9e4da;opacity:0;pointer-events:none;transition:opacity .2s}.xm-room.veil .xm-stage:after{opacity:1}.xm-room.item .xm-hs{display:none}.xm-room.item canvas{cursor:grab}.xm-room.item canvas:active{cursor:grabbing}.xm-item{position:absolute;inset:0;z-index:4;pointer-events:none}.xm-item[hidden]{display:none}.xm-item button,.xm-item a{pointer-events:auto!important}.xm-room .xm-zoom button,#xm-3dv .xm-zoom button,#xm-3dv .xm-x{all:unset;box-sizing:border-box;cursor:pointer;width:46px;height:46px;display:grid;place-items:center;background:#fff;color:#0f1f3d;font:700 24px/1 system-ui,sans-serif;border-radius:50%;box-shadow:0 4px 14px rgba(6,14,34,.22)}.xm-zoom{position:absolute;right:16px;top:50%;transform:translateY(-50%);display:grid;gap:10px}.xm-room .xm-zoom button:hover,#xm-3dv .xm-zoom button:hover,#xm-3dv .xm-x:hover{background:#0f1f3d;color:#fff}.xm-item button:focus-visible,.xm-item a:focus-visible,.xm-look:focus-visible,#xm-3dv button:focus-visible,#xm-360:focus-visible{outline:3px solid #c8952a!important;outline-offset:2px}.xm-item .xm-info{position:absolute;left:16px;right:16px;bottom:16px;margin:0 auto;width:fit-content;max-width:calc(100% - 32px);display:flex;align-items:center;gap:10px 22px;background:#fff;color:#0f1f3d;border-radius:16px;padding:12px 14px 12px 20px;box-shadow:0 10px 30px rgba(6,14,34,.2)}.xm-item .xm-info>div:first-child{min-width:0}.xm-item .xm-info b{display:block;font-size:16px;line-height:1.3;font-weight:800}.xm-item .xm-info small{display:block;font-size:13px;line-height:1.3;color:#51607a;margin-top:2px}.xm-item .xm-info .p{font-size:20px;font-weight:800;color:#8a5e0d;white-space:nowrap}.xm-room .xm-info a{background:#c8952a;color:#0f1f3d!important;font-weight:800;font-size:15px;line-height:1.2;padding:14px 20px;border-radius:11px;text-decoration:none!important;white-space:nowrap}.xm-room .xm-info a:hover{background:#e8b84b}.xm-room .xm-info a.xm-more{background:#fff;box-shadow:inset 0 0 0 1px #b9c5d6}.xm-room .xm-info a.xm-more:hover{background:#f1f5f9}.xm-room .xm-info a.xm-buy{background:#14803f;color:#fff!important;min-height:47px;padding:10px 20px;font-size:16px;border-radius:11px}.xm-room .xm-info a.xm-buy:hover{background:#0f6a33}.xm-room .xm-info a.xm-buy svg{width:20px;height:20px}.xm-item .xm-dots,#xm-3dv .xm-dots{display:flex;gap:2px;margin:0}.xm-item .xm-dots[hidden]{display:none!important}.xm-room .xm-dots .xm-dot,#xm-3dv .xm-dot{all:unset;box-sizing:border-box;cursor:pointer;width:42px;height:42px;display:grid;place-items:center;border-radius:50%}.xm-room .xm-dots .xm-dot:before,#xm-3dv .xm-dot:before{content:"";width:26px;height:26px;border-radius:50%;background:var(--c);box-shadow:0 0 0 1px rgba(15,31,61,.35)}.xm-room .xm-dots .xm-dot[aria-pressed=true]:before,#xm-3dv .xm-dot[aria-pressed=true]:before{box-shadow:0 0 0 2px #fff,0 0 0 4px #c8952a}.xm-room .xm-card .xm-look{all:unset;box-sizing:border-box;cursor:pointer;grid-column:1/-1;text-align:center;padding:11px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.4);font-weight:700;font-size:14px;line-height:1.3;color:#fff;transition:background .2s,color .2s}.xm-room .xm-card .xm-look:hover{background:var(--gold2);border-color:var(--gold2);color:var(--ink)}#xm-360{all:unset;box-sizing:border-box;cursor:pointer;position:absolute;left:14px;top:14px;z-index:9;display:flex;align-items:center;gap:8px;padding:11px 17px;border-radius:999px;background:#0f1f3d;color:#fff;font-weight:700;font-size:15px;line-height:1.3;box-shadow:0 6px 18px rgba(6,14,34,.25)}#xm-360[hidden]{display:none}#xm-360 span{color:#e8b84b;font-weight:800;font-size:17px}#xm-360:hover{background:#1e4080}#xm-3dv{padding:0;border:0;width:min(96vw,1200px);height:min(92dvh,820px);max-width:none;max-height:none;margin:auto;border-radius:20px;overflow:hidden;background:#e9e4da}#xm-3dv::backdrop{background:rgba(8,16,36,.72)}#xm-3dv canvas{position:absolute;inset:0;width:100%!important;height:100%!important;cursor:grab;touch-action:none}#xm-3dv canvas:active{cursor:grabbing}#xm-3dv .xm-x{position:absolute;right:16px;top:16px;font-size:28px}#xm-3dv .xm-dots{position:absolute;left:0;right:0;bottom:48px;justify-content:center}#xm-3dv p{position:absolute;left:0;right:0;bottom:14px;margin:0;text-align:center;font-size:13px;line-height:1.4;color:#4b5568;pointer-events:none;padding:0 12px}#xm-3dv.load:before{content:"";position:absolute;left:0;top:0;height:4px;width:35%;background:#c8952a;animation:xml 1.1s ease-in-out infinite}@media(max-width:1000px){.xm-hs span{font-size:13px;padding:7px 10px}}@media(max-width:760px){#xm-360{left:10px;top:10px;padding:8px 13px;font-size:13px}#xm-360 span{font-size:14px}.xm-room{padding:18px 0 20px}.xm-room .xm-room-h{flex-direction:column;align-items:stretch;gap:14px;width:calc(100% - 32px);margin-bottom:14px!important}.xm-room h1{font-size:clamp(17px,5.1vw,24px)}.xm-room-h p{font-size:14px}.xm-room .xm-w.xm-stage{width:100%;border-radius:0;aspect-ratio:15/16;box-shadow:none}.xm-hs{left:var(--mx);top:var(--my)}.xm-room:not(.live) .xm-hs.m0{opacity:0;pointer-events:none}.xm-hs span{font-size:13px;padding:6px 10px;left:15px}.xm-hs.l span{right:15px}.xm-room:not(.focus) .xm-hs em{display:none}.xm-room:not(.focus) .xm-hs em{font-style:normal}.xm-hs b{margin:0}.xm-room .xm-w.xm-dock{width:100%;padding:0 16px 4px;scroll-padding:0 16px;grid-auto-columns:min(74vw,290px);overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none}.xm-dock::-webkit-scrollbar{display:none}.xm-card{scroll-snap-align:center}.xm-room .xm-info{left:8px;right:8px;bottom:8px;max-width:none;width:auto;display:grid;grid-template-columns:1fr 1fr;gap:6px 10px;padding:12px}.xm-item .xm-info b{font-size:14px}.xm-room .xm-info a{padding:12px 14px;font-size:14px;text-align:center}.xm-item .xm-info .p{text-align:right;font-size:18px}.xm-item .xm-info .xm-dots{order:3;margin-left:-8px;grid-column:1/-1}.xm-item .xm-info a.xm-more{order:4}.xm-item .xm-info a.xm-buy{order:5;padding:10px 16px}.xm-room .xm-zoom{right:8px;top:36%}.xm-room .xm-zoom button{width:44px;height:44px}.xm-room.item .xm-w.xm-stage{aspect-ratio:3/4}.xm-room .xm-room-tip{right:auto;left:50%;transform:translateX(-50%);white-space:nowrap}}@media(prefers-reduced-motion:reduce){.xm-hs i:after,.xm-room.load .xm-stage:before,#xm-3dv.load:before{animation:none}.xm-stage:after{transition:none}}
CSS;
	}
	XM_Room::init();
}
