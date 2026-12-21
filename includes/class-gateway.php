<?php
/**
 * 支付宝即刻收直连（买断 / 时长包）网关：alipay.aipay.nowpaydirect.* 托管购买页。
 *
 * 接入文档：https://aipay.alipay.com/docs/vibe-pay/nowpay/direct/nowpay-direct.html
 *
 * 关键点：
 * - 无异步通知：支付结果一律以 purchase.consult 的 decision 为准（页面返回不可信）。
 * - 商品为固定一口价（在即刻收管理小程序配置），下单接口不传金额。
 * - 每个 WooCommerce 订单映射一个 external_buyer_id（vibepay_order_<id>）：一单一权益，
 *   同一买家重复下单互不影响，也不受"已有权益不重复购买"限制。
 *
 * 由 JBuildWeb 开源维护 —— https://jbuildweb.com
 */
defined( 'ABSPATH' ) || exit;

class VibePay_WC_NowPayDirect_Gateway extends WC_Payment_Gateway {

	protected $app_id;
	protected $app_private_key;
	protected $alipay_public_key;
	protected $out_product_id = '';

	/** WC API 端点名（二维码兜底页 / 状态轮询）。 */
	protected $api_base = 'vibepay_wc';

	/** 定时复查的最大次数（每 10 分钟一次，共 1 小时）。 */
	const MAX_RECHECK = 6;

	public function __construct() {
		$this->id                 = 'vibepay_wc_nowpaydirect';
		$this->has_fields         = false;
		$this->method_title       = __( '即刻收买断（Vibe Pay DIRECT）', 'vibepay-for-woocommerce' );
		$this->method_description = __( '支付宝即刻收直连买断：固定一口价商品托管购买页收款，按订单确认权益。由 JBuildWeb 开源维护。', 'vibepay-for-woocommerce' );
		$this->supports           = [ 'products' ];

		$this->init_form_fields();
		$this->init_settings();

		$this->title             = $this->get_option( 'title', __( '支付宝（即刻收买断）', 'vibepay-for-woocommerce' ) );
		$this->description       = $this->get_option( 'description', '' );
		$this->app_id            = trim( $this->get_option( 'app_id', '' ) );
		$this->app_private_key   = trim( $this->get_option( 'app_private_key', '' ) );
		$this->alipay_public_key = trim( $this->get_option( 'alipay_public_key', '' ) );
		$this->out_product_id    = trim( $this->get_option( 'out_product_id', '' ) );

		add_action( "woocommerce_update_options_payment_gateways_{$this->id}", [ $this, 'process_admin_options' ] );
		add_action( "woocommerce_api_{$this->api_base}_buy", [ $this, 'render_buy_page' ] );
		add_action( "woocommerce_api_{$this->api_base}_status", [ $this, 'ajax_status' ] );
		add_action( "woocommerce_thankyou_{$this->id}", [ $this, 'thankyou_confirm' ] );
		add_action( 'vibepay_wc_nowpaydirect_recheck', [ $this, 'cron_recheck' ] );
	}

	public function init_form_fields() {
		$this->form_fields = [
			'enabled'           => [
				'title'   => __( '启用', 'vibepay-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( '启用即刻收买断', 'vibepay-for-woocommerce' ),
				'default' => 'no',
			],
			'title'             => [
				'title'   => __( '标题', 'vibepay-for-woocommerce' ),
				'type'    => 'text',
				'default' => __( '支付宝（即刻收买断）', 'vibepay-for-woocommerce' ),
			],
			'description'       => [
				'title' => __( '描述', 'vibepay-for-woocommerce' ),
				'type'  => 'textarea',
			],
			'app_id'            => [
				'title'       => __( 'APPID', 'vibepay-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( '支付宝开放平台 → 我的应用 → 应用 APPID（16 位字符），需已申请即刻收直连接口权限。', 'vibepay-for-woocommerce' ),
				'desc_tip'    => true,
			],
			'app_private_key'   => [
				'title'       => __( '应用私钥（RSA2）', 'vibepay-for-woocommerce' ),
				'type'        => 'textarea',
				'description' => __( '用支付宝密钥工具生成的应用私钥，PEM 格式（含 BEGIN RSA PRIVATE KEY 行）。', 'vibepay-for-woocommerce' ),
				'desc_tip'    => true,
			],
			'alipay_public_key' => [
				'title'       => __( '支付宝公钥（RSA2）', 'vibepay-for-woocommerce' ),
				'type'        => 'textarea',
				'description' => __( '把「应用公钥」填到开放平台后，平台生成的「支付宝公钥」，复制到这里。', 'vibepay-for-woocommerce' ),
				'desc_tip'    => true,
			],
			'out_product_id'    => [
				'title'       => __( '即刻收商品 ID', 'vibepay-for-woocommerce' ),
				'type'        => 'text',
				'description' => __( '即刻收管理小程序 → 商品详情页复制的商品 ID（DIRECT_ 开头）。价格在小程序里配置，此处不填金额。', 'vibepay-for-woocommerce' ),
				'desc_tip'    => true,
			],
			'credit'            => [
				'title'       => __( '关于本插件', 'vibepay-for-woocommerce' ),
				'type'        => 'title',
				'description' => wp_kses_post( __( 'VibePay for WooCommerce 由 <a href="https://jbuildweb.com" target="_blank">JBuildWeb</a> 开源维护（MIT）。需要易支付 / USDT / 支付宝当面付 / Vibe Pay 收银台等更多收款方式，请看完整版 <a href="https://jbuildweb.com/product/paykit/" target="_blank">PayKit</a>。', 'vibepay-for-woocommerce' ) ),
			],
		];
	}

	/** 组装公共参数并 RSA2 签名（DIRECT 接口不接受 notify_url，不参与签名）。 */
	protected function build_request( $method, array $biz_content, array $extra = [] ) {
		$params = [
			'app_id'      => $this->app_id,
			'method'      => $method,
			'format'      => 'JSON',
			'charset'     => 'utf-8',
			'sign_type'   => 'RSA2',
			'timestamp'   => date( 'Y-m-d H:i:s' ),
			'version'     => '1.0',
			'biz_content' => wp_json_encode( $biz_content, JSON_UNESCAPED_UNICODE ),
		];
		$params = array_merge( $params, $extra );
		ksort( $params );
		$pairs = [];
		foreach ( $params as $k => $v ) {
			if ( '' === (string) $v ) {
				continue;
			}
			$pairs[] = $k . '=' . $v;
		}
		$pkey = openssl_pkey_get_private( $this->app_private_key );
		$sig  = '';
		if ( ! $pkey || ! openssl_sign( implode( '&', $pairs ), $sig, $pkey, OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'sign', __( '应用私钥无效，签名失败', 'vibepay-for-woocommerce' ) );
		}
		$params['sign'] = base64_encode( $sig );
		return $params;
	}

	/** 调用支付宝网关并解包业务响应（先验 code=10000）。 */
	protected function api_call( $method, array $biz_content ) {
		$params = $this->build_request( $method, $biz_content );
		if ( is_wp_error( $params ) ) {
			return $params;
		}
		$response = wp_remote_post( 'https://openapi.alipay.com/gateway.do', [
			'timeout' => 20,
			'headers' => [ 'Content-Type' => 'application/x-www-form-urlencoded' ],
			'body'    => $params,
		] );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$node = str_replace( '.', '_', $method ) . '_response';
		if ( ! isset( $data[ $node ] ) ) {
			return new WP_Error( 'api', __( '支付宝返回异常：', 'vibepay-for-woocommerce' ) . wp_remote_retrieve_body( $response ) );
		}
		if ( ! empty( $data[ $node ]['code'] ) && '10000' !== $data[ $node ]['code'] ) {
			return new WP_Error( 'api', $data[ $node ]['sub_msg'] ?? ( $data[ $node ]['msg'] ?? 'API error' ) );
		}
		return $data[ $node ];
	}

	/** 订单 → 权益受益人标识：一单一权益。 */
	protected function buyer_id_for( $order ) {
		return 'vibepay_order_' . $order->get_id();
	}

	/** 订单 → 幂等请求号。 */
	protected function request_no_for( $order ) {
		return 'vibepay_' . $order->get_id();
	}

	/**
	 * 下单：purchase.create 取托管购买页链接（默认 30 分钟有效，幂等）。
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return [ 'result' => 'failure' ];
		}
		if ( ! $this->app_id || ! $this->app_private_key || ! $this->alipay_public_key || ! $this->out_product_id ) {
			wc_add_notice( __( '即刻收通道未配置完成，请联系站长', 'vibepay-for-woocommerce' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		$result = $this->api_call(
			'alipay.aipay.nowpaydirect.purchase.create',
			[
				'out_request_no'    => $this->request_no_for( $order ),
				'out_product_id'    => $this->out_product_id,
				'external_buyer_id' => $this->buyer_id_for( $order ),
				'callback_url'      => $this->get_return_url( $order ),
			]
		);
		if ( is_wp_error( $result ) || empty( $result['purchase_url'] ) ) {
			wc_add_notice( __( '创建即刻收订单失败：', 'vibepay-for-woocommerce' ) . ( is_wp_error( $result ) ? $result->get_error_message() : 'no url' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		if ( ! empty( $result['purchase_qr_code'] ) ) {
			$order->update_meta_data( '_vibepay_wc_qr', $result['purchase_qr_code'] );
		}
		$order->update_status( 'pending', __( '等待即刻收付款', 'vibepay-for-woocommerce' ) );
		$order->save();
		WC()->cart->empty_cart();

		$url = $result['purchase_url'];
		if ( 0 === strpos( $url, 'https://' ) ) {
			return [ 'result' => 'success', 'redirect' => $url ];
		}

		// alipays:// 等 scheme：桌面浏览器无法直接跳转，走二维码页 + 轮询。
		return [
			'result'   => 'success',
			'redirect' => add_query_arg(
				[ 'order' => $order->get_id(), 'key' => $order->get_order_key() ],
				WC()->api_request_url( $this->api_base . '_buy' )
			),
		];
	}

	/**
	 * consult：decision=ALLOW 才确认收款并完成订单。返回 bool。
	 * 直连模式唯一的可信收款依据（callback 只是页面返回，异步通知不存在）。
	 */
	protected function consult_paid( $order ) {
		if ( ! $this->app_id || ! $this->app_private_key || ! $this->out_product_id ) {
			return false;
		}
		$result = $this->api_call(
			'alipay.aipay.nowpaydirect.purchase.consult',
			[
				'out_product_id'    => $this->out_product_id,
				'external_buyer_id' => $this->buyer_id_for( $order ),
			]
		);
		if ( is_wp_error( $result ) ) {
			$order->add_order_note( __( '即刻收 consult 查询失败：', 'vibepay-for-woocommerce' ) . $result->get_error_message() );
			return false;
		}
		if ( 'ALLOW' === ( $result['decision'] ?? '' ) ) {
			if ( ! $order->is_paid() ) {
				$order->payment_complete( $this->request_no_for( $order ) );
			}
			return true;
		}
		return false;
	}

	/** 二维码兜底页（购买链接不是 https 时）：展示托管购买二维码 + 轮询收款状态。 */
	public function render_buy_page() {
		$order = wc_get_order( absint( $_GET['order'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order || ! hash_equals( $order->get_order_key(), sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_die( __( '订单校验失败', 'vibepay-for-woocommerce' ) );
		}
		$qr = $order->get_meta( '_vibepay_wc_qr', true );
		if ( ! $qr ) {
			wp_die( __( '购买二维码不存在，请返回订单重新获取', 'vibepay-for-woocommerce' ) );
		}
		$status_url = add_query_arg(
			[ 'order' => $order->get_id(), 'key' => $order->get_order_key() ],
			WC()->api_request_url( $this->api_base . '_status' )
		);
		$return_url = $this->get_return_url( $order );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="zh"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
		echo '<title>' . esc_html__( '支付宝即刻收购买', 'vibepay-for-woocommerce' ) . '</title>';
		echo '<style>body{font-family:-apple-system,"PingFang SC","Microsoft YaHei",sans-serif;background:#f5f7fa;display:flex;justify-content:center;padding:40px 16px;margin:0}.box{background:#fff;border-radius:16px;padding:36px;max-width:380px;width:100%;text-align:center;box-shadow:0 8px 30px rgba(0,0,0,.08)}h1{font-size:20px;margin:0 0 6px}.qr{margin:8px auto 16px}.qr img{width:240px;height:240px;border:1px solid #eee;padding:8px}.tip{color:#888;font-size:13px;line-height:1.7}</style></head><body>';
		echo '<div class="box"><h1>' . esc_html__( '支付宝即刻收购买', 'vibepay-for-woocommerce' ) . '</h1><div class="tip">' . esc_html( get_bloginfo( 'name' ) ) . ' · #' . esc_html( $order->get_order_number() ) . '</div>';
		echo '<div class="qr"><img src="' . esc_url( $qr ) . '" alt="QR"></div>';
		echo '<div class="tip">' . esc_html__( '请使用支付宝「扫一扫」完成购买', 'vibepay-for-woocommerce' ) . '<br>' . esc_html__( '支付成功后本页自动跳转', 'vibepay-for-woocommerce' ) . '</div></div>';
		echo '<script>setInterval(function(){fetch(' . wp_json_encode( $status_url ) . ').then(function(r){return r.json()}).then(function(d){if(d.paid){location.href=' . wp_json_encode( $return_url ) . ';}}).catch(function(){});},4000);';
		echo '</script></body></html>';
		exit;
	}

	/** 轮询：订单状态 + consult 主动确认（直连模式无通知，靠它兜底）。 */
	public function ajax_status() {
		$order = wc_get_order( absint( $_GET['order'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order || ! hash_equals( $order->get_order_key(), sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_send_json( [ 'paid' => false ], 403 );
		}
		if ( $order->is_paid() ) {
			wp_send_json( [ 'paid' => true ] );
		}
		if ( $this->consult_paid( $order ) ) {
			wp_send_json( [ 'paid' => true ] );
		}
		wp_send_json( [ 'paid' => false ] );
	}

	/** 支付页返回后的订单确认页处理：重新 consult，未确认则安排定时复查。 */
	public function thankyou_confirm( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->is_paid() || 'vibepay_wc_nowpaydirect' !== $order->get_payment_method() ) {
			return;
		}
		if ( $this->consult_paid( $order ) ) {
			wc_print_notice( __( '支付已确认，订单完成。', 'vibepay-for-woocommerce' ), 'success' );
			return;
		}
		$tries = (int) $order->get_meta( '_vibepay_wc_tries' );
		if ( $tries < self::MAX_RECHECK ) {
			wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, 'vibepay_wc_nowpaydirect_recheck', [ $order->get_id() ] );
		}
		if ( 'pending' === $order->get_status() ) {
			wc_print_notice( __( '支付结果确认中：若您已完成付款，系统将在几分钟内自动确认，请勿重复支付。', 'vibepay-for-woocommerce' ), 'notice' );
		}
	}

	/** 定时复查：买家关掉页面也能在 1 小时内自动确认收款。 */
	public function cron_recheck( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->is_paid() || 'vibepay_wc_nowpaydirect' !== $order->get_payment_method() ) {
			return;
		}
		$tries = (int) $order->get_meta( '_vibepay_wc_tries' ) + 1;
		$order->update_meta_data( '_vibepay_wc_tries', $tries );
		$order->save();
		if ( $this->consult_paid( $order ) ) {
			return;
		}
		if ( $tries < self::MAX_RECHECK ) {
			wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, 'vibepay_wc_nowpaydirect_recheck', [ $order->get_id() ] );
		} else {
			$order->add_order_note( __( '即刻收复查 6 次仍未确认权益，请人工核对。', 'vibepay-for-woocommerce' ) );
		}
	}
}
