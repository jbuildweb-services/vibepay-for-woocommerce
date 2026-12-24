# VibePay for WooCommerce — 即刻收买断收款

支付宝**即刻收（Vibe Pay DIRECT）**买断模式的 WooCommerce 收款插件。**免营业执照**，个人开发者签约后即可给自己的网站收人民币。

由 [JBuildWeb](https://jbuildweb.com) 开源维护，MIT 协议。

## 直接下载安装

- **[点击下载插件安装包 vibepay-for-woocommerce.zip](https://github.com/jbuildweb-services/vibepay-for-woocommerce/releases/latest/download/vibepay-for-woocommerce.zip)**（最新版固定链接）
- 或前往 Releases 页面下载：https://github.com/jbuildweb-services/vibepay-for-woocommerce/releases

下载后在 WordPress 后台「**插件 → 安装插件 → 上传插件**」选择这个 zip 直接安装启用即可（无需解压，文件夹名已是干净的 `vibepay-for-woocommerce`）。

---

## 这是什么

支付宝「即刻收」是面向个人创作者/一人公司的收款产品：商品和价格在即刻收小程序里配置（固定一口价），买家在**支付宝托管购买页**付款，你的应用通过官方接口确认权益后发货。

本插件把这套能力包装成 WooCommerce 支付网关：

- 固定一口价买断（ONE_TIME），也支持时长包（ONE_TIME_DURATION）
- 结账后跳转到支付宝托管购买页；链接不是 https 时自动降级为站内二维码页
- **按订单确认权益**：每个订单对应独立的权益标识，一单买断、互不干扰
- 支付结果以 `purchase.consult` 的 `decision=ALLOW` 为唯一可信依据（直连模式**没有**异步通知）
- 买家关闭页面也不怕：每 10 分钟自动复查一次，最多复查 6 次（1 小时），到账自动完成订单
- 兼容 WooCommerce Blocks 结账与 HPOS（高性能订单存储）

## 即刻收申请教程

1. 支付宝搜索小程序 **「即刻收」**（或扫官方文档里的二维码进入）。
2. 按提示完成**实名认证与签约**（个人即可，不需要营业执照）。
3. 创建商品：填写商品资料，收费模式选 **永久买断**（或时长包），设置档位名称和价格，提交后等待审核发布。
4. 商品显示「可售」后，进入**商品详情页**，复制**商品 ID**（`DIRECT_` 开头的一串字符）——这就是插件配置里的「即刻收商品 ID」。

> 官方接入文档：https://aipay.alipay.com/docs/vibe-pay/nowpay/direct/nowpay-direct.html

## 安装与配置

### 安装

WordPress 后台 → 插件 → 安装插件 → 上传插件，上传本仓库打包的 zip 并启用。要求 WooCommerce 已安装启用。

### 配置

WooCommerce → 设置 → 支付 → **即刻收买断（Vibe Pay DIRECT）**：

| 字段 | 填写内容 |
|---|---|
| APPID | [支付宝开放平台](https://open.alipay.com) → 我的应用 → 应用 APPID（16 位字符）。应用需已申请**即刻收直连接口**权限 |
| 应用私钥（RSA2） | 用支付宝密钥工具生成的应用私钥，PEM 格式（含 BEGIN/END 行） |
| 支付宝公钥（RSA2） | 把应用公钥填到开放平台后，平台生成的「支付宝公钥」 |
| 即刻收商品 ID | 即刻收小程序商品详情页复制的 `DIRECT_` 开头 ID |

### 测试

1. 用最低价位下一笔真实订单。
2. 在支付宝托管购买页完成付款。
3. 回到订单页：应显示「支付已确认，订单完成」；即使关掉页面，最多 10 分钟内也会自动确认。
4. 若订单一直 pending：检查 APPID 的即刻收接口权限是否开通、商品在小程序里是否「可售」、订单备注里 consult 返回的错误信息。

## 常见问题

**Q: 为什么网关不在结账页显示？**
A: 需要同时满足：网关已启用、四个字段全部填好、商品在即刻收小程序里是「可售」状态（否则支付时会报错）。

**Q: 订单金额和实际扣款不一致？**
A: 这是买断模式的特性：实际扣款以**即刻收小程序里配置的价格**为准，插件下单不传金额。建议把 WooCommerce 商品价格设置为与小程序价格一致，避免买家误解。

**Q: 支持多商品/购物车吗？**
A: 即刻收商品是固定一口价，最适合「只卖一个单品」的站点（插件授权、模板、数字商品等）。买家买任何商品走的都是同一个即刻收档位价格，请据此定价。

**Q: 退款怎么处理？**
A: 直连模式不提供退款 API，在即刻收小程序 / 支付宝账单里按官方流程处理。

## 与 PayKit 完整版的关系

本插件是单网关开源版。**[PayKit](https://jbuildweb.com/product/paykit/)** 完整版在同一个插件里提供五种收款方式：易支付聚合（支付宝/微信/QQ）、USDT（TRON）、支付宝当面付、Vibe Pay 网页收银台、即刻收买断，外加实时汇率换算、手续费转嫁、Telegram 订单通知等。需要更多收款方式请移步 PayKit。

## License

MIT © 2026 [JBuildWeb](https://jbuildweb.com)
