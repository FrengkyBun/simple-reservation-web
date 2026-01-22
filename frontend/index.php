<!DOCTYPE html>
<html class="no-js" lang="zxx">
	<head>
		<!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="keywords" content="Site keywords here">
        <meta name="description" content="AMA registration form">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
		
		<!-- Site Title -->
		<title>AMA検診クリニック-Registration</title>

		<!-- Font -->
		<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"> 

		<!-- Fav Icon -->
		<link rel="icon" href="img/ama-favicon.png">
		
		<!-- Formify CSS Stylesheet -->
		<link rel="stylesheet" href="css/bootstrap.min.css">
		<link rel="stylesheet" href="css/font-awesome-all.min.css">
		<link rel="stylesheet" href="css/jquery.classycountdown.min.css">
		<link rel="stylesheet" href="css/nice-select.min.css">
		<link rel="stylesheet" href="css/reset.css">
		<link rel="stylesheet" href="css/style.css">
		
	</head>
	<body>
		
		<div class="body-bg formify-donate-layout1">
		
			<section class="formify-form formify-bg-cover" style="background-image:url('img/AMA-FormBG.svg');">
				<div class="container p-0">
					<div class="row">
						<div class="col-12">
							<!-- Welcome Banner -->
							<div class="formify-form__layout formify-form__layout--v11 formify-bg-none">
								<!-- Form Banner -->
								<div class="formify-form__banner formify-form__banner--v11 p-0">
									<div class="formify-form__banner--inner">
										<div class="formify-form__banner--content">
											<h2 class="formify-form__banner--title formify-form__banner--title-v2">ご予約はこちらから</h2>
											<p class="formify-form__banner--text formify-form__banner--text-v2">健康に気を配り、毎日自分の体調をチェックするようにしましょう。</p>
										</div>
									</div>
								</div>
								<!-- End Form Banner -->
								<div class="formify-form__layout--column">
									<!-- Form Area -->
									<div class="formify-form__area formify-form__area--v11">
										<div class="formify-form__inner formify-form__inner--v11">
											<div class="formify-form__form-box">
												<!-- Form Area -->
												<form class="formify-forms formify-forms__v11" action="#" method="post">
													<div class="row">
														<!-- Date pill toggle (hidden until a date is chosen) -->
														<div id="ama-date-toggle" class="ama-date-toggle" style="display:none;">
															<button type="button" id="ama-date-pill" class="ama-date-pill">
																<span id="ama-date-pill-text">—</span>
																<span class="ama-date-pill-back">戻る</span>
															</button>
														</div>
														
														<div class="col-12 formify">
															<div id="ama-picker" class="ama-card formify-mg-top-20">
																<div class="ama-row">
																	<div>
																		<div class="ama-cal-head">
																			<button type="button" class="ama-btn" id="ama-prev">←</button>
																		<div class="ama-month" id="ama-month"></div>
																			<button type="button" class="ama-btn" id="ama-next">→</button>
																		</div>
																		<div class="ama-dow">
																			<span>日</span><span>月</span><span>火</span><span>水</span><span>木</span><span>金</span><span>土</span>
																		</div>
																		<div id="ama-cal"></div>
																	</div>
																	<div>
																		<div id="ama-slots" class="ama-slots"></div>
																	</div>
																</div>
															</div>
														</div>
														<!-- hidden fields for your form submit -->
														<input type="hidden" name="date" id="ama-date">
														<input type="hidden" name="hour" id="ama-hour">

														<div class="col-12 formify" id="ama-form-detail">
															<h4 class="formify-forms__title formify-forms__title--small m-0">Personal Info</h4>
															<div class="row">
																<div class="col-lg-6 col-md-6 col-12">
																	<div class="form-group formify-mg-top-20">
																		<div class="formify-forms__input">
																			<input type="text" name="first-name" placeholder="First Name" required="required">
																		</div>
																	</div>
																</div>
																<div class="col-lg-6 col-md-6 col-12">
																	<div class="form-group formify-mg-top-20">
																		<div class="formify-forms__input">
																			<input type="text" name="first-name" placeholder="Last Name" required="required">
																		</div>
																	</div>
																</div>
																<div class="col-12">
																	<div class="form-group formify-mg-top-20">
																		<div class="formify-forms__input">
																			<input type="text" name="phone" id="phone" placeholder="Phone / 電話" required="required">
																		</div>
																	</div>
																</div>
															</div>
														</div>

														<!-- <div class="col-12 formify-mg-top-20">
															<h4 class="formify-forms__title formify-forms__title--small m-0">Credit Card Info</h4>
															<div class="row">
																<div class="col-12">
																	<div class="form-group formify-mg-top-20">
																		<div class="formify-forms__input">
																			<input type="email" name="last-name" placeholder="Card Number" required="required">
																			<div class="formify-forms__credit-meta">
																				<input type="text" name="expire-date" placeholder="MM / YY" required="required">
																				<input type="text" name="cvc" placeholder="CVC" required="required">
																			</div>
																		</div>
																	</div>
																</div>
															</div>
														</div> -->
														
														<div class="col-12" id="ama-form-agreement">
															<!-- Form Group -->
															<div class="form-group">
																<div class="formify-forms__spaceb">
																	<div class="formify-forms__checkbox formify-forms__checkbox--v11">
																		<input class="formify-forms-check" id="checkbox" name="checkbox" type="checkbox">
																		<label class="m-0" for="checkbox">
																			私は
																			<a href="#" id="open-terms" data-bs-toggle="modal" data-bs-target="#termsModal">利用規約</a>
																			に同意します。
																		</label>
																	</div>
																</div>
															</div>
														</div>
														<div class="col-12" id="ama-form-button">
															<!-- Form Group -->
															<div class="form-group formify-mg-top-30">
																<div class="formify-forms__button">
																	<button class="formify-btn" type="submit">送信</button>
																</div>
															</div>
														</div>
													</div>
													<!-- Form Group -->
												</form>	
												<!-- End Form Area -->
											</div>
										</div>
									</div>
									<!-- End Form Area -->
								</div>
							</div>
						</div>
					</div>
				</div>
			</section>
		</div>
		
		<!-- Terms Modal -->
		<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsTitle" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-scrollable">
				<div class="modal-content" style="border-radius:16px">
				<div class="modal-header">
					<h5 class="modal-title" id="termsTitle">利用規約</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>

				<div class="modal-body" id="termsBody">
					<!-- Put your terms here, or leave empty to load from a file -->
					<p><strong>AMA検診クリニックへようこそ。</strong>ご予約いただいた時点で、キャンセル、遅刻、個人情報の取り扱い、および該当する場合のお支払いに関する当院のポリシーにご同意いただいたものとさせていただきます。</p>

					<br/>
					<ul>
						<li>・キャンセルの場合は、24時間前までにご連絡ください。</li>
						<li>・個人情報は予約とケアの調整にのみ使用されます。</li>
						<li>・発熱などの症状がある場合は、ご来院前にクリニックまでご連絡ください。</li>
					</ul>
				</div>

				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">閉じる</button>
					<button type="button" id="acceptTermsBtn" class="btn btn-primary">同意して閉じる</button>
				</div>
				</div>
			</div>
		</div>

		<!-- Success Modal -->
		<div class="modal fade" id="reserveSuccessModal" tabindex="-1" aria-labelledby="reserveSuccessTitle" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content" style="border-radius:16px">
			<div class="modal-header">
				<h5 class="modal-title" id="reserveSuccessTitle">予約完了</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
			</div>
			<div class="modal-body">
				ご予約が完了しました。ありがとうございます。
			</div>
			<div class="modal-footer">
				<button type="button" id="reserveSuccessOk" class="btn btn-primary">
				OK
				</button>
			</div>
			</div>
		</div>
		</div>

		<!-- Reserving functionality -->
		<script src="js/reserve-main.js"></script>

		<!-- Formify Scripts -->
		<script src="js/jquery.min.js"></script>
		<script src="js/jquery-migrate.js"></script>
		<script src="js/bootstrap.min.js"></script>
		<script src="js/final-countdown.min.js"></script>
		<script src="js/nice-select.min.js"></script>
		<script src="js/main.js"></script>
		
	</body>
</html>