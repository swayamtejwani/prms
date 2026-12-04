<?php
/**
 * Homepage Services defaults for rendering and WP-CLI setup.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the section's initial text fields.
 *
 * @return array Default section text.
 */
function prms_services_defaults() {
	return array(
		'services_eyebrow'   => __( 'Our Expertise', 'prms' ),
		'services_heading'   => __( 'Placement, Staffing & HR Consulting Solutions', 'prms' ),
		'services_cta_label' => __( 'Learn More', 'prms' ),
	);
}

/**
 * Get the nine original service rows and client-supplied popup copy.
 *
 * @return array Default rows in Figma order.
 */
function prms_service_defaults() {
	return array(
		array(
			'icon'          => 'search',
			'title'         => 'HR Consulting',
			'description'   => 'Practical HR strategies aligned with your organization\'s goals.',
			'popup_content' => '<p>Our HR Consulting service provides strategic guidance and expert support to help your organization navigate complex human resources challenges and optimize performance. We offer a comprehensive range of solutions, including talent management, employee benefits administration, performance management, and HR compliance.</p>'
				. '<p>Our experienced consultants work closely with your team to develop and implement effective HR strategies tailored to your specific needs and business goals. Leveraging advanced HR technology and industry best practices, we deliver dynamic HR services that enhance workforce productivity, foster a positive work environment, and drive organizational success. Trust our HR consulting expertise to transform your human resources function into a strategic asset for your business.</p>',
		),
		array(
			'icon'          => 'shield',
			'title'         => 'Executive Search',
			'description'   => 'Identify and connect with experienced professionals for critical positions.',
			'popup_content' => '<p>Our Executive Search service is tailored to help your organization find top-tier professionals who can lead your business to new heights. We specialize in identifying and recruiting senior executives, C-level leaders, and other high-impact roles across a variety of industries, including Information Technology (IT), Finance &amp; Accounting, Engineering, and more. Leveraging our extensive network and advanced HR technology, we deliver targeted and thorough recruitment processes to ensure a perfect match for your strategic needs.</p>'
				. '<p>Our dynamic HR services encompass in-depth market research, rigorous candidate assessment, and personalized recruitment strategies, ensuring that we present only the most qualified and suitable candidates. Trust our executive search expertise to build a strong leadership team that drives innovation, growth, and success for your organization.</p>',
		),
		array(
			'icon'          => 'file-text',
			'title'         => 'Campus Recruitment',
			'description'   => 'Connect businesses with emerging talent through structured campus hiring.',
			'popup_content' => '<p>Our Campus Recruitment service is tailored to connect your organization with the brightest emerging talent from top universities and colleges. By partnering with educational institutions, we streamline the recruitment process to identify and attract highly skilled graduates who are ready to make an impact. Utilizing advanced HR technology and innovative recruitment strategies, we ensure a seamless and efficient hiring experience.</p>'
				. '<p>Our campus recruitment solutions cover a wide range of roles, from entry-level positions to specialized roles in Information Technology (IT), Engineering, Finance &amp; Accounting, and more. Trust us to deliver dynamic HR services that not only meet your immediate hiring needs but also build a strong pipeline of future leaders for your organization.</p>',
		),
		array(
			'icon'          => 'credit-card',
			'title'         => 'Permanent Placement',
			'description'   => 'Find qualified professionals for permanent roles across industries.',
			'popup_content' => '<p>Our Permanent Placement service is dedicated to connecting your business with top-tier talent for long-term employment success. We understand that finding the right candidates is crucial for your organization’s growth and stability. By leveraging our extensive network and advanced HR technology, we streamline the recruitment process to deliver cost-effective hiring solutions.</p>'
				. '<p>Our dynamic HR services encompass comprehensive candidate sourcing, meticulous screening, and thorough assessment to ensure a perfect match for your company’s needs. Specializing in a variety of industries, including Information Technology (IT), Engineering, Finance &amp; Accounting, and more, we are committed to providing permanent placement solutions that support your strategic objectives and enhance your team’s capabilities. Trust us to find the ideal candidates who will contribute to your organization’s sustained success.</p>',
		),
		array(
			'icon'          => 'briefcase',
			'title'         => 'Training and Development',
			'description'   => 'Develop workforce capabilities through focused learning and development.',
			'popup_content' => '<p>Our Training and Development service is designed to enhance your workforce\'s skills and capabilities, ensuring your team remains competitive and motivated. We offer a comprehensive range of training programs and workshops tailored to meet the specific needs of your organization. Leveraging advanced HR technology and industry best practices, our dynamic HR services include everything from leadership development and technical training to soft skills enhancement and compliance training.</p>'
				. '<p>Our expert trainers and consultants work closely with you to identify skill gaps and develop customized training solutions that align with your business goals. By investing in our training and development services, you empower your employees to achieve their full potential, driving productivity, innovation, and overall organizational success. Trust us to create a learning environment that fosters continuous growth and development.</p>',
		),
		array(
			'icon'          => 'award',
			'title'         => 'Payroll Management',
			'description'   => 'Streamline payroll administration and workforce processes.',
			'popup_content' => '<p>Our Payroll Management service offers comprehensive solutions to streamline and optimize your payroll processes. We handle every aspect of payroll administration, from accurate and timely salary disbursements to tax calculations and compliance with labor laws. Utilizing advanced HR technology, our payroll solutions are tailored to meet the unique needs of your organization, ensuring cost-effective and error-free management.</p>'
				. '<p>Whether you have a small team or a large workforce, our dynamic HR services ensure seamless integration with your existing systems. By entrusting your payroll management to us, you can focus on your core business activities while we ensure your employees are paid accurately and on time, enhancing overall satisfaction and productivity.</p>',
		),
		array(
			'icon'          => 'search',
			'title'         => 'Temporary Staffing',
			'description'   => 'Flexible workforce solutions for short-term and changing business requirements.',
			'popup_content' => '<p>Our Temporary Staffing service provides your business with the flexibility and reliability needed to meet fluctuating workforce demands. We specialize in sourcing and placing skilled temporary staff across various industries, including Information Technology (IT), Engineering, FMCG, and more. Utilizing advanced HR technology and a meticulous recruitment process, we deliver cost-effective hiring solutions tailored to your specific needs.</p>'
				. '<p>Our dynamic HR services ensure quick access to a pool of qualified candidates who can seamlessly integrate into your operations, whether you need short-term support for seasonal projects, special assignments, or unexpected absences. With a focus on both immediate hiring and maintaining a high standard of talent, our temporary staffing solutions help your business maintain productivity and operational efficiency, regardless of staffing challenges.</p>',
		),
		array(
			'icon'          => 'shield',
			'title'         => 'Mass Hiring',
			'description'   => 'Efficient recruitment solutions for organizations with high-volume hiring needs.',
			'popup_content' => '<p>Our Mass Hiring service is designed to efficiently and effectively manage large-scale recruitment campaigns, ensuring your business has access to a vast pool of qualified candidates. Leveraging advanced HR technology and a streamlined recruitment process, we provide cost-effective hiring solutions tailored to your specific needs.</p>'
				. '<p>Our expert team specializes in bulk hiring across various industries, including Information Technology (IT), Engineering, FMCG, and more, ensuring that we deliver the right talent quickly. With a focus on both permanent placement and temporary staffing, we ensure a seamless and dynamic HR service that supports your business\'s growth and operational needs. Trust us for immediate hiring and comprehensive talent management to meet your large-scale staffing requirements.</p>',
		),
		array(
			'icon'          => 'file-text',
			'title'         => 'RPO',
			'description'   => 'Extend your recruitment capabilities with dedicated talent acquisition support.',
			'popup_content' => '<p>Our Recruitment Process Outsourcing (RPO) service provides a comprehensive solution to streamline and optimize your hiring process. By partnering with us, you gain access to our expertise in talent acquisition, advanced HR technology, and dynamic HR services tailored to meet your unique business needs.</p>'
				. '<p>We handle every aspect of the recruitment process, from job profiling and candidate sourcing to interviewing, onboarding, and compliance. Specializing in various industries, including Information Technology (IT), Engineering, Finance &amp; Accounting, and more, our RPO solutions ensure cost-effective hiring, improved quality of hire, and enhanced candidate experience. By outsourcing your recruitment process to us, you can focus on your core business activities while we deliver top-notch talent that drives your organization’s success. Trust our RPO service to elevate your hiring strategy and achieve your workforce goals efficiently.</p>',
		),
	);
}
